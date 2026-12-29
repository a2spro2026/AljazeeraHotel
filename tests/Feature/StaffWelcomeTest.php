<?php

namespace Tests\Feature;

use App\Models\HotelUser;
use App\Support\StaffWelcome;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffWelcomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_messages_follow_the_staff_status(): void
    {
        $reception = StaffWelcome::accessMessage('Amina', 'Réception');
        $direction = StaffWelcome::accessMessage('Karim', 'Direction');
        $reconnect = StaffWelcome::reconnectMessage('Amina', 'Réception');

        $this->assertStringContainsString('Bonjour Amina', $reception);
        $this->assertStringContainsString('Réception', $reception);
        $this->assertStringContainsString('Bonjour Karim', $direction);
        $this->assertStringContainsString('Direction', $direction);
        $this->assertStringContainsString('Reconnectez-vous', $reconnect);
        $this->assertStringContainsString('saisies sont conservées', $reconnect);
        $this->assertNotSame($reception, $direction);
    }

    public function test_login_flashes_a_kind_welcome_for_the_user_profile(): void
    {
        HotelUser::create([
            'code' => 'Ut0001',
            'nom' => 'Amina Test',
            'profil' => 'Réception',
            'login' => 'amina.recep',
            'password' => 'secret123',
            'email' => 'amina@hotel.test',
            'autorisations' => [
                'dashboard' => ['saisir' => false, 'modifier' => false, 'supprimer' => false, 'imprimer' => false, 'voir' => true],
            ],
        ]);

        $this->post('/espace/admin/login', [
            'login' => 'amina.recep',
            'password' => 'secret123',
        ])->assertRedirect(route('home'));
        $this->post('/espace/login/code', ['code' => session('login_otp_preview')])
            ->assertRedirect(route('admin'))
            ->assertSessionHas('staff_welcome', StaffWelcome::accessMessage('Amina Test', 'Réception'));

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Bonjour Amina Test', false)
            ->assertSee('Réception', false);
    }
}
