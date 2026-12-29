<?php

namespace Tests\Feature;

use App\Mail\LoginCodeMail;
use App\Models\HotelUser;
use App\Support\HotelAdminMessages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StaffLoginOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        $path = HotelAdminMessages::path();
        if (File::exists($path)) {
            File::delete($path);
        }
        if (File::exists($path.'.lock')) {
            File::delete($path.'.lock');
        }
        parent::tearDown();
    }

    public function test_staff_without_email_cannot_open_a_session(): void
    {
        HotelUser::create([
            'code' => 'Ut0201',
            'nom' => 'Sans Mail',
            'profil' => 'Réception',
            'login' => 'sans.mail',
            'password' => 'Secret1234',
        ]);

        $this->post('/espace/admin/login', ['login' => 'sans.mail', 'password' => 'Secret1234'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('login_error')
            ->assertSessionMissing('space_admin')
            ->assertSessionMissing('login_otp_pending');
    }

    public function test_staff_must_enter_the_emailed_code(): void
    {
        Mail::fake();

        HotelUser::create([
            'code' => 'Ut0202',
            'nom' => 'Amina',
            'profil' => 'Réception',
            'login' => 'amina.otp',
            'password' => 'Secret1234',
            'email' => 'amina.otp@hotel.test',
        ]);

        $this->post('/espace/admin/login', ['login' => 'amina.otp', 'password' => 'Secret1234'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('login_otp_pending')
            ->assertSessionMissing('space_admin');

        Mail::assertSent(LoginCodeMail::class, fn (LoginCodeMail $mail) => $mail->hasTo('amina.otp@hotel.test'));

        $this->get('/')->assertOk()->assertSee('Code reçu par e-mail', false);

        $this->post('/espace/login/code', ['code' => '000000'])
            ->assertRedirect(route('home'))
            ->assertSessionMissing('space_admin');

        $this->post('/espace/login/code', ['code' => session('login_otp_preview')])
            ->assertRedirect(route('admin'))
            ->assertSessionHas('space_admin', true)
            ->assertSessionMissing('login_otp_pending');
    }

    public function test_direction_profile_skips_the_email_code(): void
    {
        HotelUser::create([
            'code' => 'Ut0203',
            'nom' => 'Directrice',
            'profil' => 'Direction',
            'login' => 'dir.otp',
            'password' => 'Secret1234',
        ]);

        $this->post('/espace/admin/login', ['login' => 'dir.otp', 'password' => 'Secret1234'])
            ->assertRedirect(route('admin'))
            ->assertSessionHas('space_admin', true)
            ->assertSessionMissing('login_otp_pending');
    }

    public function test_login_panel_offers_remember_and_direction_password_help(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Se souvenir de moi', false)
            ->assertSee('Mot de passe oublié', false)
            ->assertSee('La Direction vous enverra un nouveau mot de passe', false)
            ->assertDontSee('Accès réservé au personnel', false);
    }

    public function test_forgotten_password_is_requested_by_email_and_sent_by_direction(): void
    {
        Mail::fake();
        config(['admin_spaces.admin.manager_logins' => ['chef']]);

        $user = HotelUser::create([
            'code' => 'Ut0301',
            'nom' => 'Nora',
            'profil' => 'Réception',
            'login' => 'nora.recep',
            'password' => 'Secret1234',
            'email' => 'nora@hotel.test',
        ]);

        $this->post('/espace/mot-de-passe-oublie', ['email' => 'nora@hotel.test'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('login_forgot', true);

        $this->assertDatabaseHas('hotel_password_requests', [
            'hotel_user_id' => $user->id,
            'status' => 'pending',
        ]);

        $requestId = (int) \App\Models\HotelPasswordRequest::query()->value('id');

        $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'chef',
            'space_admin_profil' => 'Direction',
            'space_admin_auth' => null,
        ])->postJson('/admin/api/users/password-requests/'.$requestId.'/envoyer', [
            'password' => 'Nouveau1234',
        ])->assertOk();

        Mail::assertSent(\App\Mail\DirectionPasswordMail::class, function ($mail) {
            return $mail->hasTo('nora@hotel.test') && $mail->password === 'Nouveau1234';
        });

        $this->flushSession();
        $this->post('/espace/admin/login', ['login' => 'nora.recep', 'password' => 'Secret1234'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('login_error');

        $this->post('/espace/admin/login', ['login' => 'nora.recep', 'password' => 'Nouveau1234'])
            ->assertRedirect(route('home'))
            ->assertSessionMissing('space_admin')
            ->assertSessionHas('login_otp_pending');
    }

    public function test_direction_can_save_a_staff_email(): void
    {
        config(['admin_spaces.admin.manager_logins' => ['chef']]);

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'chef'])
            ->postJson('/admin/api/users', [
                'nom' => 'Mail Recep',
                'profil' => 'Réception',
                'login' => 'mail.recep',
                'password' => 'Secret1234',
                'email' => 'mail.recep@hotel.test',
            ])
            ->assertOk()
            ->assertJsonPath('users.0.email', 'mail.recep@hotel.test');
    }
}
