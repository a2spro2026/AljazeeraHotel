<?php

namespace Tests\Feature;

use App\Models\HotelUser;
use App\Support\HotelExercice;
use App\Support\HotelPresence;
use App\Support\HotelState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoPointageLoginTest extends TestCase
{
    use RefreshDatabase;

    private const PE_ID = 'PeT901';

    private const NOM = 'AutoPointage Test 901';

    private ?string $presenceOriginal = null;

    private ?string $stateOriginal = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->presenceOriginal = is_file(HotelPresence::path()) ? (string) file_get_contents(HotelPresence::path()) : null;
        $this->stateOriginal = is_file(HotelState::path()) ? (string) file_get_contents(HotelState::path()) : null;
        $this->seedStaff();
        $this->clearTodayClose();
    }

    protected function tearDown(): void
    {
        $this->restore(HotelPresence::path(), $this->presenceOriginal);
        $this->restore(HotelState::path(), $this->stateOriginal);
        parent::tearDown();
    }

    public function test_login_points_entree_and_logout_records_sortie(): void
    {
        $this->makeUser();

        $this->post('/espace/admin/login', ['login' => 'auto.pt901', 'password' => 'Secret1234'])
            ->assertRedirect();

        $row = $this->todayRow();
        $this->assertNotNull($row);
        $this->assertSame('present', $row['statut'] ?? null);
        $this->assertNotEmpty($row['arrivee'] ?? null);
        $this->assertEmpty($row['depart'] ?? null);
        $arrivee = $row['arrivee'];

        $this->post('/espace/admin/login', ['login' => 'auto.pt901', 'password' => 'Secret1234'])
            ->assertRedirect();
        $again = $this->todayRow();
        $this->assertSame($arrivee, $again['arrivee'] ?? null);

        $this->post('/espace/admin/logout')->assertRedirect();

        $out = $this->todayRow();
        $this->assertNotNull($out);
        $this->assertSame($arrivee, $out['arrivee'] ?? null);
        $this->assertNotEmpty($out['depart'] ?? null);
    }

    public function test_login_does_not_overwrite_an_existing_absence(): void
    {
        $date = HotelExercice::clock()->toDateString();
        HotelPresence::upsertPointage(self::PE_ID, self::NOM, $date, null, null, null, 'resp', 'Responsable', 'absent');
        $this->makeUser();

        $this->post('/espace/admin/login', ['login' => 'auto.pt901', 'password' => 'Secret1234'])
            ->assertRedirect();

        $row = $this->todayRow();
        $this->assertSame('absent', $row['statut'] ?? null);
        $this->assertEmpty($row['arrivee'] ?? null);
    }

    public function test_logout_without_entree_does_not_create_a_sortie(): void
    {
        $this->makeUser();
        $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'auto.pt901',
            'space_admin_nom' => self::NOM,
            'space_admin_code' => 'UtT901',
            'space_admin_profil' => 'Réception',
        ])->post('/espace/admin/logout')->assertRedirect();

        $this->assertNull($this->todayRow());
    }

    private function makeUser(): void
    {
        HotelUser::create([
            'code' => 'UtT901',
            'nom' => self::NOM,
            'profil' => 'Réception',
            'login' => 'auto.pt901',
            'password' => 'Secret1234',
        ]);
    }

    private function seedStaff(): void
    {
        $path = HotelState::path();
        $data = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
        $keys = is_array($data['keys'] ?? null) ? $data['keys'] : [];
        $list = is_array($keys['aj_pers'] ?? null) ? array_values($keys['aj_pers']) : [];
        $list = array_values(array_filter($list, fn ($row) => ! is_array($row) || ($row['id'] ?? '') !== self::PE_ID));
        $list[] = [
            'id' => self::PE_ID,
            'nom' => self::NOM,
            'debut' => '2020-01-01',
            'fin' => '',
            'profil' => 'Réception',
        ];
        $keys['aj_pers'] = $list;
        $data['keys'] = $keys;
        file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function clearTodayClose(): void
    {
        $path = HotelPresence::path();
        if (! is_file($path)) {
            return;
        }
        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data)) {
            return;
        }
        $date = HotelExercice::clock()->toDateString();
        if (isset($data['closed'][$date])) {
            unset($data['closed'][$date]);
            file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
    }

    private function todayRow(): ?array
    {
        $date = HotelExercice::clock()->toDateString();
        foreach (HotelPresence::load()['entries'] as $row) {
            if (($row['peId'] ?? '') === self::PE_ID && ($row['date'] ?? '') === $date) {
                return $row;
            }
        }

        return null;
    }

    private function restore(string $path, ?string $original): void
    {
        if ($original === null) {
            @unlink($path);
        } else {
            file_put_contents($path, $original);
        }
    }
}
