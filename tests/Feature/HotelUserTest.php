<?php

namespace Tests\Feature;

use App\Models\HotelUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HotelUserTest extends TestCase
{
    use RefreshDatabase;

    private function asDirection(): self
    {
        config(['admin_spaces.admin.manager_logins' => ['chef']]);

        return $this->withSession(['space_admin' => true, 'space_admin_login' => 'chef']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nom' => 'Test Réception',
            'profil' => 'Réception',
            'contrat' => 'CDI',
            'remu_type' => 'Salaire',
            'login' => 'recep1',
            'password' => 'Secret1234',
        ], $overrides);
    }

    public function test_direction_creates_user_with_hashed_password(): void
    {
        $this->asDirection()->postJson('/admin/api/users', $this->payload())
            ->assertOk()
            ->assertJsonPath('users.0.id', 'Ut0001')
            ->assertJsonPath('users.0.login', 'recep1')
            ->assertJsonMissingPath('users.0.password');

        $user = HotelUser::first();
        $this->assertNotSame('Secret1234', $user->password);
        $this->assertTrue(Hash::check('Secret1234', $user->password));
    }

    public function test_password_required_on_create_and_kept_when_empty_on_edit(): void
    {
        $this->asDirection()->postJson('/admin/api/users', $this->payload(['password' => '']))
            ->assertStatus(422)->assertJsonValidationErrors('password');

        $this->asDirection()->postJson('/admin/api/users', $this->payload())->assertOk();
        $this->asDirection()->postJson('/admin/api/users', $this->payload(['edit' => 'Ut0001', 'nom' => 'Renommé', 'password' => '']))
            ->assertOk()->assertJsonPath('users.0.nom', 'Renommé');

        $this->assertTrue(Hash::check('Secret1234', HotelUser::first()->password));
    }

    public function test_direction_profile_can_keep_employment_fields(): void
    {
        $this->asDirection()->postJson('/admin/api/users', $this->payload([
            'profil' => 'Direction', 'contrat' => 'CDD', 'debut' => '2026-01-01', 'formation' => 'BTS',
            'remu_type' => 'Salaire', 'salaire' => 5000, 'remu_dest' => 'Vir',
            'cin_copy' => [
                'name' => 'cin.pdf',
                'type' => 'application/pdf',
                'data' => 'data:application/pdf;base64,JVBERi0xLjQK',
            ],
        ]))->assertOk()
            ->assertJsonPath('users.0.contrat', 'CDD')
            ->assertJsonPath('users.0.debut', '2026-01-01')
            ->assertJsonPath('users.0.formation', 'BTS')
            ->assertJsonPath('users.0.remu_type', 'Salaire')
            ->assertJsonPath('users.0.salaire', '5000.00')
            ->assertJsonPath('users.0.remu_dest', 'Vir')
            ->assertJsonPath('users.0.has_cin_copy', true)
            ->assertJsonMissingPath('users.0.cin_copy');

        $this->asDirection()->getJson('/admin/api/users/Ut0001')
            ->assertOk()
            ->assertJsonPath('user.cin_copy.name', 'cin.pdf')
            ->assertJsonPath('user.remu_dest', 'Vir');
    }

    public function test_direction_can_create_restau_user(): void
    {
        $this->asDirection()->postJson('/admin/api/users', $this->payload([
            'nom' => 'Responsable Restau',
            'profil' => 'Restau',
            'login' => 'restau1',
        ]))->assertOk()->assertJsonPath('users.0.profil', 'Restau');

        HotelUser::where('login', 'restau1')->update(['email' => 'restau1@hotel.test']);
        $this->flushSession();
        $this->post('/espace/admin/login', ['login' => 'restau1', 'password' => 'Secret1234'])
            ->assertRedirect(route('home'))
            ->assertSessionMissing('space_admin');
        $this->post('/espace/login/code', ['code' => session('login_otp_preview')])
            ->assertRedirect(route('admin'))
            ->assertSessionHas('space_admin_profil', 'Restau');
    }

    public function test_login_must_be_unique(): void
    {
        $this->asDirection()->postJson('/admin/api/users', $this->payload())->assertOk();
        $this->asDirection()->postJson('/admin/api/users', $this->payload(['nom' => 'Autre']))
            ->assertStatus(422)->assertJsonValidationErrors('login');
    }

    public function test_non_direction_cannot_manage_users(): void
    {
        $this->getJson('/admin/api/users')->assertForbidden();

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'recep1', 'space_admin_profil' => 'Réception'])
            ->getJson('/admin/api/users')->assertForbidden();
    }

    public function test_autorisations_are_saved_for_one_user(): void
    {
        $this->asDirection()->postJson('/admin/api/users', $this->payload())->assertOk();

        $this->asDirection()->postJson('/admin/api/users/Ut0001/auth', [
            'autorisations' => [
                'dashboard' => ['saisir' => true, 'modifier' => false, 'supprimer' => false, 'imprimer' => true, 'voir' => true],
            ],
        ])->assertOk()
            ->assertJsonPath('users.0.autorisations.dashboard.saisir', true)
            ->assertJsonPath('users.0.autorisations.dashboard.modifier', false);
    }

    public function test_administration_account_opens_the_admin_space(): void
    {
        config([
            'admin_spaces.administration.login' => 'bureau',
            'admin_spaces.administration.password' => 'Secret1234',
            'admin_spaces.administration.route' => 'admin',
            'admin_spaces.administration.gate' => 'admin',
            'admin_spaces.administration.label' => 'Administration',
        ]);

        $this->post('/espace/administration/login', ['login' => 'bureau', 'password' => 'Secret1234'])
            ->assertRedirect(route('admin'))
            ->assertSessionHas('space_admin', true)
            ->assertSessionHas('space_admin_login', 'bureau');
    }

    public function test_user_logs_into_space_allowed_by_profile_only(): void
    {
        HotelUser::create($this->payload() + ['code' => 'Ut0001', 'email' => 'recep1@hotel.test']);

        $this->post('/espace/admin/login', ['login' => 'recep1', 'password' => 'Secret1234'])
            ->assertRedirect(route('home'))
            ->assertSessionMissing('space_admin');
        $this->post('/espace/login/code', ['code' => session('login_otp_preview')])
            ->assertRedirect(route('admin'))
            ->assertSessionHas('space_admin', true)
            ->assertSessionHas('space_admin_profil', 'Réception');

        $this->post('/espace/facturation/login', ['login' => 'recep1', 'password' => 'Secret1234'])
            ->assertRedirect(route('home'))
            ->assertSessionMissing('space_facturation');

        $this->post('/espace/admin/login', ['login' => 'recep1', 'password' => 'mauvais'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('login_error');
    }

    public function test_direction_password_change_closes_the_previous_session(): void
    {
        HotelUser::create($this->payload() + ['code' => 'Ut0001', 'email' => 'recep1@hotel.test']);

        $this->post('/espace/admin/login', ['login' => 'recep1', 'password' => 'Secret1234']);
        $this->post('/espace/login/code', ['code' => session('login_otp_preview')])
            ->assertRedirect(route('admin'));
        $this->assertTrue((bool) session('space_admin'));

        $oldSession = [
            'space_admin' => true,
            'space_admin_login' => 'recep1',
            'space_admin_profil' => 'Réception',
            'space_auth_epoch' => (int) session('space_auth_epoch', 1),
        ];

        $this->flushSession();
        $this->asDirection()->postJson('/admin/api/users', $this->payload([
            'edit' => 'Ut0001',
            'password' => 'Nouveau1234',
        ]))->assertOk();

        $this->withSession($oldSession)->get('/admin')
            ->assertRedirect(route('home'))
            ->assertSessionHas('login_error');

        $this->flushSession();
        $this->post('/espace/admin/login', ['login' => 'recep1', 'password' => 'Secret1234'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('login_error');
    }

    public function test_commercial_user_enters_the_sections_that_were_authorized(): void
    {
        HotelUser::create([
            'code' => 'Ut0009',
            'nom' => 'Sara',
            'profil' => 'S. Commercial',
            'login' => 'Commercial',
            'password' => 'Secret1234',
            'email' => 'commercial@hotel.test',
            'autorisations' => [
                'ch-etat' => ['saisir' => false, 'modifier' => false, 'supprimer' => false, 'imprimer' => false, 'voir' => true],
            ],
        ]);

        $this->post('/espace/commercial/login', ['login' => 'Commercial', 'password' => 'Secret1234'])
            ->assertRedirect(route('home'));
        $this->post('/espace/login/code', ['code' => session('login_otp_preview')])
            ->assertRedirect(route('admin'))
            ->assertSessionHas('space_admin', true)
            ->assertSessionHas('space_admin_profil', 'S. Commercial')
            ->assertSessionHas('space_admin_auth', fn ($auth) => ($auth['ch-etat']['voir'] ?? false) === true);
    }

    public function test_accueil_commercial_logs_in_with_autorisations(): void
    {
        $this->asDirection()->postJson('/admin/api/users', [
            'kind' => 'commercial',
            'nom' => 'Amine Accueil',
            'profil' => 'Accueil',
            'login' => 'amine.accueil',
            'password' => 'Secret1234',
            'email' => 'amine@hotel.test',
        ])->assertOk()->assertJsonPath('users.0.id', 'Co0001');

        HotelUser::where('login', 'amine.accueil')->update([
            'autorisations' => [
                'dashboard' => ['saisir' => false, 'modifier' => false, 'supprimer' => false, 'imprimer' => false, 'voir' => true],
            ],
        ]);

        $this->post('/espace/commercial/login', ['login' => 'amine.accueil', 'password' => 'Secret1234'])
            ->assertRedirect(route('home'));
        $this->post('/espace/login/code', ['code' => session('login_otp_preview')])
            ->assertRedirect(route('admin'))
            ->assertSessionHas('space_admin', true)
            ->assertSessionHas('space_admin_profil', 'Accueil')
            ->assertSessionHas('space_admin_auth', fn ($auth) => ($auth['dashboard']['voir'] ?? false) === true);
    }
}
