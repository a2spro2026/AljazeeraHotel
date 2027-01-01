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
        $this->assertArrayNotHasKey('aj_restau_plats', $keys);
        $this->assertArrayNotHasKey('aj_restau_recettes', $keys);
    }

    public function test_pointage_reads_staff_names_without_the_personnel_file(): void
    {
        $session = [
            'space_admin' => true,
            'space_admin_login' => 'resp.pt',
            'space_admin_profil' => 'Réception',
            'space_admin_auth' => [
                'pers-pointage' => ['saisir' => true, 'modifier' => true, 'voir' => true],
            ],
        ];
        $request = \Illuminate\Http\Request::create('/admin/api/state', 'GET');
        $request->setLaravelSession($this->app['session.store']);
        foreach ($session as $key => $value) {
            $request->session()->put($key, $value);
        }

        $payload = \App\Support\AdminAccess::filterStatePayload($request, ['keys' => [
            'aj_pers' => [[
                'id' => 'Pe0001', 'nom' => 'Amina', 'cin' => 'AB123', 'remu' => '3000',
                'debut' => '2025-03-01', 'fin' => '', 'entree' => '08:30', 'mobile' => '0600000000',
            ]],
            'aj_frns' => [['id' => 'F1']],
        ]]);
        $staff = (array) $payload['keys']->aj_pers;

        $this->assertTrue(\App\Support\AdminAccess::canReadStateKey($request, 'aj_pers'));
        $this->assertFalse(\App\Support\AdminAccess::canWriteStateKey($request, 'aj_pers'));
        $this->assertSame('Amina', $staff[0]['nom']);
        $this->assertSame('08:30', $staff[0]['entree']);
        $this->assertArrayNotHasKey('cin', $staff[0]);
        $this->assertArrayNotHasKey('remu', $staff[0]);
        $this->assertArrayNotHasKey('mobile', $staff[0]);
        $this->assertObjectNotHasProperty('aj_frns', $payload['keys']);
    }

    public function test_personnel_file_right_only_feeds_the_pointage_count(): void
    {
        $session = [
            'space_admin' => true,
            'space_admin_login' => 'resp.fiche',
            'space_admin_profil' => 'Réception',
            'space_admin_auth' => [
                'pers-fiche' => ['voir' => true, 'saisir' => true, 'modifier' => true, 'supprimer' => false, 'imprimer' => true],
                'pers-pointage' => ['saisir' => true, 'modifier' => true, 'voir' => true],
            ],
        ];
        $request = \Illuminate\Http\Request::create('/admin/api/state', 'GET');
        $request->setLaravelSession($this->app['session.store']);
        foreach ($session as $key => $value) {
            $request->session()->put($key, $value);
        }

        $payload = \App\Support\AdminAccess::filterStatePayload($request, ['keys' => [
            'aj_pers' => [[
                'id' => 'Pe0001', 'nom' => 'Amina', 'cin' => 'AB123', 'remu' => '3000',
                'debut' => '2025-03-01', 'fin' => '', 'entree' => '08:30', 'mobile' => '0600000000',
            ]],
        ]]);
        $staff = (array) $payload['keys']->aj_pers;

        $this->assertFalse(\App\Support\AdminAccess::canSeePersonnelFile($request));
        $this->assertSame('Amina', $staff[0]['nom']);
        $this->assertArrayNotHasKey('cin', $staff[0]);
        $this->assertArrayNotHasKey('remu', $staff[0]);
        $this->assertArrayNotHasKey('mobile', $staff[0]);

        $html = $this->withSession($session)->get('/admin')->assertOk()->getContent();
        $this->assertStringContainsString('window.ajCanSeePersFiche', $html);
        $this->assertStringContainsString("if(id==='pers-fiche'&&!window.ajCanSeePersFiche())return false;", $html);
    }

    public function test_direction_keeps_the_personnel_file(): void
    {
        $request = \Illuminate\Http\Request::create('/admin', 'GET');
        $request->setLaravelSession($this->app['session.store']);
        $request->session()->put('space_admin', true);
        $request->session()->put('space_admin_login', 'dir.fiche');
        $request->session()->put('space_admin_profil', 'Direction');
        $request->session()->put('space_admin_auth', [
            'pers-fiche' => ['voir' => true],
        ]);

        $this->assertTrue(\App\Support\AdminAccess::canSeePersonnelFile($request));
    }

    public function test_restau_with_recette_write_can_save_receipts(): void
    {
        HotelUser::create([
            'code' => 'Ut0109',
            'nom' => 'Chef Restau',
            'profil' => 'Restau',
            'login' => 'restau.ok',
            'password' => 'Secret1234',
            'autorisations' => [
                'restau-recette' => ['saisir' => true, 'modifier' => true, 'supprimer' => false, 'imprimer' => true, 'voir' => true],
            ],
        ]);

        $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'restau.ok',
            'space_admin_profil' => 'Restau',
        ])->postJson('/admin/api/state', [
            'keys' => [
                'aj_restau_recettes' => [
                    ['id' => 'RR0001', 'num' => 'RC0001', 'date' => '2026-12-21', 'montant' => 120.5],
                ],
            ],
        ])->assertOk();
    }

    public function test_reception_cannot_overwrite_restau_receipts(): void
    {
        HotelUser::create([
            'code' => 'Ut0110',
            'nom' => 'Recep Restau',
            'profil' => 'Réception',
            'login' => 'recep.restau',
            'password' => 'Secret1234',
            'autorisations' => [
                'ch-occupees' => ['saisir' => true, 'modifier' => true, 'supprimer' => false, 'imprimer' => true, 'voir' => true],
            ],
        ]);

        $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'recep.restau',
            'space_admin_profil' => 'Réception',
        ])->postJson('/admin/api/state', [
            'keys' => [
                'aj_restau_recettes' => [
                    ['id' => 'RR0001', 'montant' => 10],
                ],
            ],
        ])->assertForbidden();
    }

    public function test_administration_without_matrix_keeps_full_access_on_login(): void
    {
        HotelUser::create([
            'code' => 'Ut0108',
            'nom' => 'Bureau',
            'profil' => 'Administration',
            'login' => 'bureau.admin',
            'password' => 'Secret1234',
            'email' => 'bureau@hotel.test',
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

    public function test_user_without_web_bell_cannot_read_web_reservations(): void
    {
        HotelUser::create([
            'code' => 'Ut0111',
            'nom' => 'Sans Cloche Web',
            'profil' => 'Réception',
            'login' => 'sans.cloche.web',
            'password' => 'Secret1234',
            'autorisations' => [
                'dashboard' => ['saisir' => false, 'modifier' => false, 'supprimer' => false, 'imprimer' => false, 'voir' => true],
            ],
        ]);

        $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'sans.cloche.web',
            'space_admin_profil' => 'Réception',
        ])->getJson('/admin/api/web-reservations')->assertForbidden();
    }

    public function test_user_with_web_bell_can_read_web_reservations(): void
    {
        HotelUser::create([
            'code' => 'Ut0112',
            'nom' => 'Cloche Web',
            'profil' => 'Réception',
            'login' => 'cloche.web',
            'password' => 'Secret1234',
            'autorisations' => [
                'bell-web' => ['saisir' => false, 'modifier' => false, 'supprimer' => false, 'imprimer' => false, 'voir' => true],
            ],
        ]);

        $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'cloche.web',
            'space_admin_profil' => 'Réception',
        ])->getJson('/admin/api/web-reservations')->assertOk();
    }

    public function test_chef_bell_can_read_order_state_keys(): void
    {
        HotelUser::create([
            'code' => 'Ut0113',
            'nom' => 'Cloche Chef',
            'profil' => 'Réception',
            'login' => 'cloche.chef',
            'password' => 'Secret1234',
            'autorisations' => [
                'bell-chef' => ['saisir' => false, 'modifier' => false, 'supprimer' => false, 'imprimer' => false, 'voir' => true],
            ],
        ]);

        $session = [
            'space_admin' => true,
            'space_admin_login' => 'cloche.chef',
            'space_admin_profil' => 'Réception',
            'space_admin_auth' => [
                'bell-chef' => ['voir' => true],
            ],
        ];

        $keys = $this->withSession($session)->getJson('/admin/api/state')->assertOk()->json('keys');
        $this->assertIsArray($keys);
        $this->assertArrayNotHasKey('aj_frns', $keys);

        $request = \Illuminate\Http\Request::create('/admin/api/state', 'GET');
        $request->setLaravelSession($this->app['session.store']);
        foreach ($session as $key => $value) {
            $request->session()->put($key, $value);
        }
        $this->assertTrue(\App\Support\AdminAccess::canReadStateKey($request, 'aj_etat_cmd'));
        $this->assertTrue(\App\Support\AdminAccess::canReadStateKey($request, 'aj_bons'));
        $this->assertFalse(\App\Support\AdminAccess::canWriteStateKey($request, 'aj_etat_cmd'));
        $this->assertFalse(\App\Support\AdminAccess::canWriteStateKey($request, 'aj_bons'));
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
