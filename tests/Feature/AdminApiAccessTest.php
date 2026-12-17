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

    public function test_user_password_must_have_eight_characters(): void
    {
        config(['admin_spaces.admin.manager_logins' => ['chef']]);

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'chef'])
            ->postJson('/admin/api/users', [
                'nom' => 'Court',
                'profil' => 'Réception',
                'login' => 'court1',
                'password' => 'abcdefg',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }
}
