<?php

namespace Tests\Feature;

use App\Models\HotelUser;
use App\Support\AdminAccess;
use App\Support\HotelState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationResponsableAuthTest extends TestCase
{
    use RefreshDatabase;

    private array $direction = [
        'space_admin' => true,
        'space_admin_login' => 'dir.test',
        'space_admin_profil' => 'Direction',
        'space_admin_auth' => null,
    ];

    private ?string $stateBackup = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stateBackup = is_file(HotelState::path()) ? file_get_contents(HotelState::path()) : null;
    }

    protected function tearDown(): void
    {
        if ($this->stateBackup !== null) {
            file_put_contents(HotelState::path(), $this->stateBackup);
        } else {
            @unlink(HotelState::path());
        }
        parent::tearDown();
    }

    public function test_responsable_list_keeps_only_authorized_accounts(): void
    {
        HotelUser::create([
            'code' => 'Ut0001',
            'nom' => 'Resp Autorise',
            'profil' => 'Réception',
            'login' => 'resp.ok',
            'password' => 'Secret1234',
            'autorisations' => [
                'ch-reservations' => ['voir' => true, 'saisir' => true],
            ],
        ]);
        HotelUser::create([
            'code' => 'Ut0002',
            'nom' => 'Sans Droit',
            'profil' => 'House Keeping',
            'login' => 'resp.no',
            'password' => 'Secret1234',
            'autorisations' => [
                'pers-pointage' => ['voir' => true],
            ],
        ]);
        HotelUser::create([
            'code' => 'Ut0003',
            'nom' => 'Chef Complet',
            'profil' => 'Direction',
            'login' => 'resp.dir',
            'password' => 'Secret1234',
            'autorisations' => [],
        ]);

        $names = AdminAccess::reservationResponsableNames();
        $this->assertContains('Resp Autorise', $names);
        $this->assertContains('Chef Complet', $names);
        $this->assertNotContains('Sans Droit', $names);

        $html = $this->withSession($this->direction)->get('/admin')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/window\.AJ_RESPONSABLES=(.*?);/', $html, $payload));
        $this->assertStringContainsString('Resp Autorise', $payload[1]);
        $this->assertStringContainsString('Chef Complet', $payload[1]);
        $this->assertStringNotContainsString('Sans Droit', $payload[1]);
        $this->assertSame(1, preg_match('/window\.ajResponsablesList=function\(extra\)\{(.*?)\n    \};/s', $html, $match));
        $this->assertStringContainsString('AJ_RESPONSABLES', $match[1]);
        $this->assertStringNotContainsString('aj_pers', $match[1]);
        $this->assertStringNotContainsString('aj_resa_log', $match[1]);
        $this->assertStringNotContainsString('AJ_USERS_NOMS', $match[1]);
    }
}
