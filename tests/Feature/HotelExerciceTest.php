<?php

namespace Tests\Feature;

use App\Models\HotelUser;
use App\Support\HotelExercice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotelExerciceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2027, 3, 10));
        config(['admin_spaces.developer_login' => 'dev.test']);
    }

    private function makeUser(string $login, string $profil, array $extra = [], string $code = 'Ut0301'): void
    {
        HotelUser::create([
            'code' => $code,
            'nom' => 'Test Exercice',
            'profil' => $profil,
            'login' => $login,
            'password' => 'Secret1234',
            'autorisations' => [
                'ch-occupees' => ['saisir' => false, 'modifier' => false, 'supprimer' => false, 'imprimer' => false, 'voir' => true],
            ] + $extra,
        ]);
    }

    public function test_authorized_staff_picks_an_allowed_exercice_once_after_login(): void
    {
        $this->travelTo(now()->setDate(2028, 3, 10));
        $this->makeUser('recep.ex', 'Réception', ['exercice-2026' => ['voir' => true], 'exercice-2027' => ['voir' => false]]);

        $this->post('/espace/admin/login', ['login' => 'recep.ex', 'password' => 'Secret1234'])
            ->assertRedirect(route('app.direction'));

        $this->get('/admin-app')->assertOk()
            ->assertSee('id="spaceExerciceForm"', false)
            ->assertSee('data-year="2026"', false)
            ->assertSee('data-year="2028"', false)
            ->assertDontSee('data-year="2027"', false);

        $this->post('/espace/login/exercice', ['exercice' => '2026'])
            ->assertRedirect('/admin')->assertSessionHas('staff_welcome');
        $this->post('/espace/login/exercice', ['exercice' => '2028']);
        $this->get('/admin')->assertOk()->assertSee('id="ajExerciceVal">2026<', false)->assertSee('const year=2026;', false);
        $this->get('/admin-app')->assertRedirect('/admin');

        // Retirer l'autorisation ramène l'utilisateur sur l'année en cours.
        $user = HotelUser::first();
        $user->update(['autorisations' => ['ch-occupees' => ['voir' => true]]]);
        $this->get('/admin')->assertOk()->assertSee('const year=2028;', false);
    }

    public function test_staff_cannot_force_a_forbidden_exercice(): void
    {
        $this->travelTo(now()->setDate(2028, 3, 10));
        $this->makeUser('recep.ex', 'Réception', ['exercice-2026' => ['voir' => true]]);

        $this->post('/espace/admin/login', ['login' => 'recep.ex', 'password' => 'Secret1234', 'exercice' => '2027'])
            ->assertRedirect(route('app.direction'));
        $this->post('/espace/login/exercice', ['exercice' => '2027'])
            ->assertSessionHas(HotelExercice::SESSION_KEY, 2028);
    }

    public function test_only_direction_can_grant_exercices(): void
    {
        $this->makeUser('recep.ex', 'Réception');
        $this->makeUser('gest.ex', 'Réception', ['cfg-users' => ['modifier' => true]], 'Ut0302');
        $this->makeUser('dir.ex', 'Direction', ['cfg-users' => ['modifier' => true]], 'Ut0303');
        $payload = ['autorisations' => ['ch-occupees' => ['voir' => true], 'exercice-2026' => ['voir' => true]]];

        $this->post('/espace/admin/login', ['login' => 'gest.ex', 'password' => 'Secret1234']);
        $this->postJson('/admin/api/users/Ut0301/auth', $payload)->assertOk();
        $this->assertArrayNotHasKey('exercice-2026', HotelUser::where('code', 'Ut0301')->first()->autorisations);

        $this->post('/espace/admin/login', ['login' => 'dir.ex', 'password' => 'Secret1234']);
        $this->get('/admin')->assertOk()->assertSee('"manage":true', false);
        $this->postJson('/admin/api/users/Ut0301/auth', $payload)->assertOk();
        $this->assertTrue(HotelUser::where('code', 'Ut0301')->first()->autorisations['exercice-2026']['voir']);

        $this->post('/espace/admin/login', ['login' => 'gest.ex', 'password' => 'Secret1234']);
        $this->postJson('/admin/api/users/Ut0301/auth', ['autorisations' => ['ch-occupees' => ['voir' => true]]])->assertOk();
        $this->assertTrue(HotelUser::where('code', 'Ut0301')->first()->autorisations['exercice-2026']['voir']);
    }

    public function test_configured_direction_login_saves_exercices_from_the_user_form(): void
    {
        config(['admin_spaces.admin.login' => 'conf.dir', 'admin_spaces.admin.password' => 'Secret1234']);
        $this->makeUser('recep.ex', 'Réception');
        $row = fn (bool $on) => ['saisir' => false, 'modifier' => false, 'supprimer' => false, 'imprimer' => false, 'voir' => $on];
        $auth = ['exercice-2027' => $row(false), 'exercice-2026' => $row(true), 'ch-occupees' => $row(true)];

        $this->post('/espace/admin/login', ['login' => 'conf.dir', 'password' => 'Secret1234']);
        $this->get('/admin')->assertOk()->assertSee('"manage":true', false);
        $this->postJson('/admin/api/users', ['edit' => 'Ut0301', 'kind' => 'user', 'nom' => 'Test', 'profil' => 'Réception',
            'login' => 'recep.ex', 'autorisations' => $auth])->assertOk();
        $this->assertTrue(HotelUser::first()->autorisations['exercice-2026']['voir']);
        $this->postJson('/admin/api/users/Ut0301/auth', ['autorisations' => $auth])->assertOk()
            ->assertJsonPath('users.0.autorisations.exercice-2026.voir', true);
        $this->getJson('/admin/api/users/Ut0301')->assertJsonPath('user.autorisations.exercice-2026.voir', true);
    }

    public function test_an_exercice_alone_does_not_open_the_admin(): void
    {
        $this->withSession(['space_admin' => true, 'space_admin_login' => 'x.y', 'space_admin_profil' => 'Réception',
            'space_admin_auth' => ['exercice-2026' => ['voir' => true]]])->get('/admin')->assertForbidden();
    }

    public function test_direction_opens_the_chosen_exercice_and_sees_it_read_only(): void
    {
        $this->makeUser('dir.ex', 'Direction');

        $this->post('/espace/admin/login', ['login' => 'dir.ex', 'password' => 'Secret1234', 'exercice' => '2026'])
            ->assertRedirect(route('admin'))
            ->assertSessionHas(HotelExercice::SESSION_KEY, 2026);

        $this->get('/admin')->assertOk()->assertSee('id="ajExerciceVal">2026<', false)->assertSee('const year=2026;', false)
            ->assertDontSee('name="exercice"', false);

        $this->post('/espace/exercice', ['exercice' => '2027'])->assertNotFound();
        $this->assertSame(2026, session(HotelExercice::SESSION_KEY));
    }

    public function test_invalid_exercice_falls_back_to_current_year(): void
    {
        $this->makeUser('dir.ex', 'Direction');

        $this->post('/espace/admin/login', ['login' => 'dir.ex', 'password' => 'Secret1234', 'exercice' => '1999'])
            ->assertSessionHas(HotelExercice::SESSION_KEY, 2027);
    }

    public function test_staff_stays_on_the_current_year(): void
    {
        $this->makeUser('recep.ex', 'Réception');

        $this->post('/espace/admin/login', ['login' => 'recep.ex', 'password' => 'Secret1234', 'exercice' => '2026'])
            ->assertSessionMissing(HotelExercice::SESSION_KEY);

        $this->withSession([HotelExercice::SESSION_KEY => 2026])->get('/admin')->assertOk()
            ->assertSee('id="ajExerciceVal">2027<', false)->assertSee('const year=2027;', false);
    }

    public function test_developer_can_choose(): void
    {
        $this->makeUser('dev.test', 'Administration');

        $this->post('/espace/admin/login', ['login' => 'dev.test', 'password' => 'Secret1234', 'exercice' => '2026'])
            ->assertSessionHas(HotelExercice::SESSION_KEY, 2026);

        $this->get('/admin')->assertOk()->assertSee('id="ajExerciceVal">2026<', false)->assertSee('const year=2026;', false);
    }

    public function test_midnight_asks_everyone_to_reconnect_then_wishes_the_new_year(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-31 23:30:00', HotelExercice::HOTEL_TZ));
        $this->makeUser('dir.ex', 'Direction');
        $this->post('/espace/admin/login', ['login' => 'dir.ex', 'password' => 'Secret1234', 'exercice' => '2026'])
            ->assertSessionHas(HotelExercice::SESSION_KEY, 2026);
        $this->get('/admin')->assertOk()->assertSee('id="ajExerciceVal">2026<', false);

        $this->travelTo(\Carbon\Carbon::parse('2027-01-01 00:05:00', HotelExercice::HOTEL_TZ));
        $this->get('/admin')->assertRedirect(route('app.direction'));
        $this->get('/admin-app')->assertOk()->assertSee('exercice 2027 commence. Reconnectez-vous.', false);

        $this->post('/espace/admin/login', ['login' => 'dir.ex', 'password' => 'Secret1234', 'exercice' => '2027'])
            ->assertRedirect('/admin')
            ->assertSessionHas('staff_welcome', \App\Support\StaffWelcome::newYearMessage(2027));
        $this->get('/admin')->assertOk()
            ->assertSee('id="ajExerciceVal">2027<', false)
            ->assertSee('const year=2027;', false)
            ->assertSee('félicitations pour le nouvel an', false);

        $this->post('/espace/admin/login', ['login' => 'dir.ex', 'password' => 'Secret1234', 'exercice' => '2026'])
            ->assertSessionHas(HotelExercice::SESSION_KEY, 2026);
        $this->get('/admin')->assertOk()->assertSee('id="ajExerciceVal">2026<', false);
    }

    public function test_hotel_midnight_starts_the_new_year_before_utc(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-31 23:30:00', HotelExercice::HOTEL_TZ));
        $this->assertSame(2026, HotelExercice::current());

        $this->travelTo(\Carbon\Carbon::parse('2027-01-01 00:10:00', HotelExercice::HOTEL_TZ));
        $this->assertSame('2026-12-31', now('UTC')->toDateString());
        $this->assertSame(2027, HotelExercice::current());
    }

    public function test_years_and_login_forms(): void
    {
        $this->assertSame([2027, 2026], HotelExercice::years());
        $this->travelTo(now()->setDate(2026, 12, 30));
        $this->assertSame([2027, 2026], HotelExercice::years());

        $this->get('/admin-app')->assertOk()->assertSee('id="login_exercice"', false);
    }

    public function test_every_login_path_leads_to_the_single_login_page(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('href="'.route('app.direction').'"', false)
            ->assertDontSee('id="spaceLoginForm"', false);

        $this->get('/admin')->assertRedirect(route('app.direction'));
        $this->post('/espace/admin/login', ['login' => 'inconnu', 'password' => 'faux', 'statut_ui' => 'reception', 'exercice' => '2026'])
            ->assertRedirect(route('app.direction'));
        $this->get('/admin-app')->assertOk()
            ->assertSee('Identifiant ou mot de passe incorrect.')
            ->assertSee('id="login_statut" name="statut_ui" value="reception"', false);

        $this->withSession(['space_admin' => true])->get('/admin-app')->assertRedirect('/admin');
        $this->withSession(['space_admin' => true, 'login_error' => 'Refus'])->get('/admin-app')->assertOk()->assertSee('Refus');
    }
}
