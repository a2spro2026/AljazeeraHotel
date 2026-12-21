<?php

namespace Tests\Feature;

use App\Models\HotelUser;
use App\Support\HotelReservations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminApiAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_reception_without_reservation_write_cannot_save_reservations(): void
    {
        HotelUser::create([
            'code' => 'Ut0101',
            'nom' => 'Recep',
            'profil' => 'Réception',
            'login' => 'recep.api',
            'password' => 'secret123',
            'autorisations' => [
                'ch-etat' => ['saisir' => false, 'modifier' => false, 'supprimer' => false, 'imprimer' => false, 'voir' => true],
            ],
        ]);

        $before = is_file(HotelReservations::path()) ? md5_file(HotelReservations::path()) : '';

        $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'recep.api',
            'space_admin_profil' => 'Réception',
            'space_admin_auth' => [
                'ch-etat' => ['voir' => true],
            ],
        ])->postJson('/admin/api/reservations', [
            'resas' => [],
            'log' => [],
            'statuses' => [],
        ])->assertForbidden();

        $after = is_file(HotelReservations::path()) ? md5_file(HotelReservations::path()) : '';
        $this->assertSame($before, $after);
    }

    public function test_reception_with_occupied_write_can_save_reservations(): void
    {
        HotelUser::create([
            'code' => 'Ut0102',
            'nom' => 'Recep Plus',
            'profil' => 'Réception',
            'login' => 'recep.ok',
            'password' => 'secret123',
            'autorisations' => [
                'ch-occupees' => ['saisir' => true, 'modifier' => true, 'supprimer' => false, 'imprimer' => true, 'voir' => true],
            ],
        ]);

        $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'recep.ok',
            'space_admin_profil' => 'Réception',
        ])->postJson('/admin/api/reservations', [
            'resas' => [],
            'log' => [],
            'statuses' => [],
        ])->assertOk();
    }

    public function test_reception_cannot_overwrite_suppliers_state(): void
    {
        HotelUser::create([
            'code' => 'Ut0103',
            'nom' => 'Recep Stock',
            'profil' => 'Réception',
            'login' => 'recep.state',
            'password' => 'secret123',
            'autorisations' => [
                'ch-occupees' => ['saisir' => true, 'modifier' => true, 'supprimer' => false, 'imprimer' => true, 'voir' => true],
            ],
        ]);

        $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'recep.state',
            'space_admin_profil' => 'Réception',
        ])->postJson('/admin/api/state', [
            'keys' => [
                'aj_frns' => [],
            ],
        ])->assertForbidden();
    }

    public function test_space_login_accepts_bcrypt_password(): void
    {
        config([
            'admin_spaces.admin.login' => 'Direction',
            'admin_spaces.admin.password' => Hash::make('SecretDir1'),
        ]);

        $this->post('/espace/admin/login', [
            'login' => 'Direction',
            'password' => 'SecretDir1',
        ])->assertRedirect(route('admin'))
            ->assertSessionHas('space_admin', true);
    }

    public function test_user_password_must_have_ten_characters_letter_and_digit(): void
    {
        config(['admin_spaces.admin.manager_logins' => ['chef']]);

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'chef'])
            ->postJson('/admin/api/users', [
                'nom' => 'Court',
                'profil' => 'Réception',
                'login' => 'court1',
                'password' => 'abcdefghi',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_administration_with_matrix_cannot_write_suppliers(): void
    {
        HotelUser::create([
            'code' => 'Ut0104',
            'nom' => 'Admin Restreint',
            'profil' => 'Administration',
            'login' => 'admin.limite',
            'password' => 'Secret1234',
            'autorisations' => [
                'dashboard' => ['saisir' => false, 'modifier' => false, 'supprimer' => false, 'imprimer' => false, 'voir' => true],
            ],
        ]);

        $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'admin.limite',
            'space_admin_profil' => 'Administration',
        ])->postJson('/admin/api/state', [
            'keys' => [
                'aj_frns' => [],
            ],
        ])->assertForbidden();
    }

    public function test_user_without_rights_cannot_read_state(): void
    {
        HotelUser::create([
            'code' => 'Ut0105',
            'nom' => 'Sans Droit',
            'profil' => 'Réception',
            'login' => 'sans.droit',
            'password' => 'Secret1234',
            'autorisations' => [],
        ]);

        $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'sans.droit',
            'space_admin_profil' => 'Réception',
        ])->getJson('/admin/api/state')->assertForbidden();
    }

    public function test_reception_cannot_read_reservations(): void
    {
        HotelUser::create([
            'code' => 'Ut0106',
            'nom' => 'Cuisine',
            'profil' => 'Réception',
            'login' => 'cuisine.api',
            'password' => 'Secret1234',
            'autorisations' => [
                'fiche' => ['saisir' => false, 'modifier' => false, 'supprimer' => false, 'imprimer' => false, 'voir' => true],
            ],
        ]);

        $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'cuisine.api',
            'space_admin_profil' => 'Réception',
        ])->getJson('/admin/api/reservations')->assertForbidden();
    }

    public function test_reception_state_read_hides_supplier_keys(): void
    {
        HotelUser::create([
            'code' => 'Ut0107',
            'nom' => 'Recep Lecture',
            'profil' => 'Réception',
            'login' => 'recep.read',
            'password' => 'Secret1234',
            'autorisations' => [
                'ch-occupees' => ['saisir' => false, 'modifier' => false, 'supprimer' => false, 'imprimer' => false, 'voir' => true],
            ],
        ]);

        $keys = $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'recep.read',
            'space_admin_profil' => 'Réception',
        ])->getJson('/admin/api/state')->assertOk()->json('keys');

        $this->assertIsArray($keys);
        $this->assertArrayNotHasKey('aj_frns', $keys);
        $this->assertArrayNotHasKey('aj_pers', $keys);
    }

    public function test_administration_without_matrix_keeps_full_access_on_login(): void
    {
        HotelUser::create([
            'code' => 'Ut0108',
            'nom' => 'Bureau',
            'profil' => 'Administration',
            'login' => 'bureau.admin',
            'password' => 'Secret1234',
            'autorisations' => [],
        ]);

        $this->post('/espace/admin/login', ['login' => 'bureau.admin', 'password' => 'Secret1234'])
            ->assertRedirect(route('admin'));
        $this->assertTrue(session()->exists('space_admin_auth'));
        $this->assertNull(session('space_admin_auth'));

        $this->get('/admin')->assertOk();
    }

    public function test_user_password_without_digit_is_rejected(): void
    {
        config(['admin_spaces.admin.manager_logins' => ['chef']]);

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'chef'])
            ->postJson('/admin/api/users', [
                'nom' => 'Sans chiffre',
                'profil' => 'Réception',
                'login' => 'sanschiffre',
                'password' => 'Abcdefghij',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_user_photo_over_400ko_is_rejected(): void
    {
        config(['admin_spaces.admin.manager_logins' => ['chef']]);
        $raw = str_repeat('A', 400 * 1024 + 20);
        $photo = 'data:image/png;base64,'.base64_encode($raw);

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'chef'])
            ->postJson('/admin/api/users', [
                'nom' => 'Photo',
                'profil' => 'Réception',
                'login' => 'photo1',
                'password' => 'Secret1234',
                'photo' => $photo,
            ])
            ->assertStatus(422);
    }
}
