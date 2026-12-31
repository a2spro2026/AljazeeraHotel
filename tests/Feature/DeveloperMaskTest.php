<?php

namespace Tests\Feature;

use App\Support\DeveloperMask;
use App\Support\HotelFicheJournal;
use App\Support\HotelPresence;
use App\Support\HotelReservations;
use App\Support\HotelState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DeveloperMaskTest extends TestCase
{
    use RefreshDatabase;

    private const LOGIN = 'secret.dev';

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/aj-mask-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($this->dir.'/app');
        $this->app->useStoragePath($this->dir);
        config([
            'admin_spaces.developer_login' => self::LOGIN,
            'admin_spaces.admin.login' => self::LOGIN,
            'admin_spaces.admin.password' => 'Secret1234',
            'admin_spaces.admin.manager_logins' => [self::LOGIN],
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function assertHidden(string $content): void
    {
        $this->assertStringNotContainsStringIgnoringCase(self::LOGIN, $content);
    }

    public function test_developer_login_never_reaches_the_browser(): void
    {
        $row = ['uid' => 'u1', 'num' => '101', 'nom' => 'Client', 'commercial' => 'SECRET.DEV', 'validated' => true,
            'statusChambre' => 'occupee', 'date' => now()->toDateString(), 'depart' => now()->addDay()->toDateString(), 'at' => 1];
        File::put(HotelReservations::path(), json_encode(['resas' => ['101' => $row], 'log' => [$row], 'statuses' => []]));
        $event = ['num' => '101', 'from' => 'disponible', 'to' => 'occupee', 'ts' => 1, 'by' => self::LOGIN];
        File::put(HotelState::path(), json_encode(['keys' => ['aj_ch_status_log' => [$event]], 'timestamps' => ['aj_ch_status_log' => 1]]));
        File::put(HotelPresence::path(), json_encode(['entries' => [['id' => 'p1|2026-12-01', 'peId' => 'p1', 'date' => '2026-12-01',
            'source' => 'pointage', 'saisiParLogin' => self::LOGIN, 'saisiParNom' => self::LOGIN]]]));
        File::put(HotelFicheJournal::path(), json_encode(['entries' => [['fingerprint' => 'x', 'captured_at' => now()->toIso8601String(),
            'login' => self::LOGIN, 'confirmed' => true, 'row' => HotelFicheJournal::present($row)]]]));

        $this->post('/espace/admin/login', ['login' => self::LOGIN, 'password' => 'Secret1234'])->assertRedirect(route('admin'));
        $this->assertHidden((string) session('staff_welcome'));

        $html = $this->get('/admin')->assertOk()->assertSee('window.AJ_IS_DEV=true', false)->getContent();
        $this->assertHidden($html);

        foreach (['session-keepalive', 'reservations', 'state', 'presence', 'fiche-archive', 'admin-messages'] as $api) {
            $this->assertHidden($this->getJson('/admin/api/'.$api)->assertOk()->getContent());
        }
        $this->assertHidden($this->postJson('/admin/api/admin-messages', ['text' => 'Bonjour à tous'])->assertOk()->getContent());

        // Un navigateur qui renvoie l'ancienne valeur ne la réintroduit pas.
        $this->assertHidden($this->postJson('/admin/api/reservations', ['resas' => ['101' => $row], 'log' => [$row]])->assertOk()->getContent());
        $this->assertHidden(File::get(HotelReservations::path()));
        HotelState::savePatch(['aj_ch_status_log' => [$event, ['ts' => 2] + $event]]);
        $this->assertHidden(File::get(HotelState::path()));
    }

    public function test_developer_photo_is_shown_only_to_the_developer(): void
    {
        File::ensureDirectoryExists($this->dir.'/app/private');
        File::put($this->dir.'/app/private/developer-photo.jpg', 'photo-test');
        $src = 'data:image/jpeg;base64,'.base64_encode('photo-test');

        $this->withSession(['space_admin' => true, 'space_admin_login' => self::LOGIN])
            ->get('/admin')->assertOk()->assertSee($src, false);
        $this->withSession(['space_admin' => true, 'space_admin_login' => 'Direction'])
            ->get('/admin')->assertOk()->assertDontSee($src, false);
    }

    public function test_only_author_fields_are_masked(): void
    {
        $out = DeveloperMask::scrub(['nom' => self::LOGIN, 'validePar' => self::LOGIN, 'by' => 'Amina', 'rows' => [['commercial' => self::LOGIN]]]);

        $this->assertSame(['nom' => self::LOGIN, 'validePar' => DeveloperMask::ALIAS, 'by' => 'Amina', 'rows' => [['commercial' => DeveloperMask::ALIAS]]], $out);
    }
}
