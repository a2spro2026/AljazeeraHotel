<?php

namespace Tests\Feature;

use App\Support\AdminAccess;
use App\Support\HotelState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonnelDeleteSyncTest extends TestCase
{
    use RefreshDatabase;

    private ?string $stateOriginal = null;

    protected function setUp(): void
    {
        parent::setUp();
        $path = HotelState::path();
        $this->stateOriginal = is_file($path) ? (string) file_get_contents($path) : null;
    }

    protected function tearDown(): void
    {
        $path = HotelState::path();
        if ($this->stateOriginal === null) {
            @unlink($path);
        } else {
            file_put_contents($path, $this->stateOriginal);
        }
        parent::tearDown();
    }

    public function test_deleted_staff_stays_removed_after_state_merge(): void
    {
        HotelState::savePatch([
            'aj_pers' => [
                ['id' => 'PeT902', 'nom' => 'Fiche Test 902', 'profil' => 'Réception'],
                ['id' => 'PeT903', 'nom' => 'Fiche Test 903', 'profil' => 'Réception'],
            ],
        ]);

        HotelState::savePatch([
            'aj_pers' => [
                ['id' => 'PeT902', 'nom' => 'Fiche Test 902', 'profil' => 'Réception', '_deleted' => true],
                ['id' => 'PeT903', 'nom' => 'Fiche Test 903', 'profil' => 'Réception'],
            ],
        ]);

        $list = (array) (HotelState::load()['keys']->aj_pers ?? []);
        $byId = [];
        foreach ($list as $row) {
            if (is_array($row) && isset($row['id'])) {
                $byId[$row['id']] = $row;
            }
        }

        $this->assertTrue(! empty($byId['PeT902']['_deleted']));
        $this->assertTrue(empty($byId['PeT903']['_deleted']));
    }

    public function test_pointage_payload_hides_deleted_staff(): void
    {
        $request = \Illuminate\Http\Request::create('/admin/api/state', 'GET');
        $request->setLaravelSession($this->app['session.store']);
        $request->session()->put('space_admin', true);
        $request->session()->put('space_admin_login', 'resp.del');
        $request->session()->put('space_admin_profil', 'Réception');
        $request->session()->put('space_admin_auth', [
            'pers-pointage' => ['saisir' => true, 'modifier' => true, 'voir' => true],
        ]);

        $payload = AdminAccess::filterStatePayload($request, ['keys' => [
            'aj_pers' => [
                ['id' => 'PeT902', 'nom' => 'Fiche Test 902', 'debut' => '2020-01-01', 'entree' => '08:30', '_deleted' => true],
                ['id' => 'PeT903', 'nom' => 'Fiche Test 903', 'debut' => '2020-01-01', 'entree' => '08:30'],
            ],
        ]]);
        $staff = array_values((array) $payload['keys']->aj_pers);

        $this->assertCount(1, $staff);
        $this->assertSame('PeT903', $staff[0]['id']);
    }
}
