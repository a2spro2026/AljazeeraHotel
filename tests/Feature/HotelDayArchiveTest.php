<?php

namespace Tests\Feature;

use App\Support\HotelFicheJournal;
use App\Support\HotelReservations;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class HotelDayArchiveTest extends TestCase
{
    private ?string $archiveBackup = null;

    private function reservationsHash(): string
    {
        $path = HotelReservations::path();

        return is_file($path) ? (string) md5_file($path) : '';
    }

    protected function setUp(): void
    {
        parent::setUp();
        $path = HotelFicheJournal::path();
        $this->archiveBackup = File::exists($path) ? File::get($path) : null;
        if (File::exists($path)) {
            File::delete($path);
        }
    }

    protected function tearDown(): void
    {
        $path = HotelFicheJournal::path();
        if ($this->archiveBackup === null) {
            if (File::exists($path)) {
                File::delete($path);
            }
        } else {
            File::put($path, $this->archiveBackup);
        }
        if (File::exists($path.'.lock')) {
            File::delete($path.'.lock');
        }
        parent::tearDown();
    }

    public function test_fiche_archive_requires_admin_session(): void
    {
        $before = $this->reservationsHash();

        $this->getJson('/admin/api/fiche-archive')->assertForbidden();

        $this->assertSame($before, $this->reservationsHash());
    }

    public function test_fiche_archive_refuses_non_developer(): void
    {
        config(['admin_spaces.developer_login' => 'zerragui']);
        $before = $this->reservationsHash();

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'chef'])
            ->getJson('/admin/api/fiche-archive')
            ->assertForbidden();

        $this->assertSame($before, $this->reservationsHash());
    }

    public function test_fiche_archive_returns_server_journal_for_developer(): void
    {
        config(['admin_spaces.developer_login' => 'zerragui']);
        $before = $this->reservationsHash();

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'zerragui'])
            ->getJson('/admin/api/fiche-archive')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('source', 'server')
            ->assertJsonStructure([
                'events', 'reservations', 'occupees', 'balance_sejours', 'balance_paiement',
                'balance_clients', 'fiches_clients', 'factures_clients', 'recettes',
                'etats_commande', 'bons', 'reglements_achats', 'mouvements_stock',
                'reservations_web', 'counts', 'generated_at',
            ]);

        $occupees = $this->withSession(['space_admin' => true, 'space_admin_login' => 'zerragui'])
            ->getJson('/admin/api/fiche-archive')
            ->json('occupees');
        if (is_array($occupees) && $occupees !== []) {
            $this->assertArrayHasKey('responsable', $occupees[0]);
            $this->assertArrayHasKey('origine', $occupees[0]);
        }

        $this->assertSame($before, $this->reservationsHash());
    }

    public function test_fiche_archive_keeps_an_unconfirmed_entry_and_filters_it(): void
    {
        config(['admin_spaces.developer_login' => 'zerragui']);
        $before = $this->reservationsHash();

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'zerragui'])
            ->postJson('/admin/api/fiche-archive', [
                'resas' => [
                    '909' => [
                        'validated' => true,
                        'statusChambre' => 'occupee',
                        'nom' => 'Client Archive Test',
                        'commercial' => 'Responsable Archive',
                        'date' => '2026-12-18',
                        'depart' => '2026-12-20',
                        'montant' => 400,
                        'paye' => 100,
                        'uid' => 'archive-test-uid-1',
                        'ref' => 'RG9090',
                    ],
                ],
                'log' => [],
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'zerragui'])
            ->getJson('/admin/api/fiche-archive?client=Archive%20Test&responsable=Responsable%20Archive&from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertJsonFragment([
                'nom' => 'Client Archive Test',
                'responsable' => 'Responsable Archive',
                'archive' => 'Non confirmée serveur',
            ]);

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'chef'])
            ->getJson('/admin/api/fiche-archive?client=Archive%20Test')
            ->assertForbidden();

        $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'recep.noarchive',
            'space_admin_profil' => 'Réception',
            'space_admin_auth' => ['ch-etat' => ['voir' => true]],
        ])->postJson('/admin/api/fiche-archive', ['resas' => [], 'log' => []])
            ->assertForbidden();

        $this->assertSame($before, $this->reservationsHash());
    }

    public function test_fiche_archive_full_period_gives_kpi_fields(): void
    {
        config(['admin_spaces.developer_login' => 'zerragui']);
        $before = $this->reservationsHash();

        $payload = $this->withSession(['space_admin' => true, 'space_admin_login' => 'zerragui'])
            ->getJson('/admin/api/fiche-archive?from=2000-01-01&to=2031-12-31')
            ->assertOk()
            ->assertJsonStructure(['occupees', 'balance_sejours', 'bons', 'recettes', 'commandes_app', 'counts' => ['commandes_app']])
            ->json();

        foreach (array_merge($payload['occupees'], $payload['balance_sejours']) as $stay) {
            $this->assertArrayHasKey('esp', $stay);
            $this->assertGreaterThanOrEqual(0, (float) $stay['esp']);
        }
        foreach ($payload['bons'] as $bon) {
            $this->assertArrayHasKey('paye', $bon);
            $this->assertArrayHasKey('solde', $bon);
            $this->assertEqualsWithDelta((float) ($bon['total'] ?? 0), (float) $bon['paye'] + (float) $bon['solde'], 0.01);
        }
        foreach ($payload['commandes_app'] as $order) {
            $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', (string) $order['date']);
            $this->assertArrayHasKey('montant', $order);
        }

        $this->assertSame($before, $this->reservationsHash());
    }

    public function test_fiche_archive_page_has_six_kpis_and_no_global_filters(): void
    {
        config(['admin_spaces.developer_login' => 'zerragui']);
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->artisan('migrate')->assertSuccessful();

        $html = $this->withSession(['space_admin' => true, 'space_admin_login' => 'zerragui'])
            ->get('/admin')
            ->assertOk()
            ->getContent();

        foreach (['faKTotal', 'faKOcc', 'faKAch', 'faKPaye', 'faKEsp', 'faKSolde'] as $id) {
            $this->assertStringContainsString('id="'.$id.'"', $html);
        }
        foreach (['faJour', 'faFrom', 'faTo', 'faMonth', 'faClient', 'faResp', 'faSearch'] as $id) {
            $this->assertStringNotContainsString('id="'.$id.'"', $html);
        }
        $kpis = strpos($html, 'id="faKTotal"');
        $this->assertNotFalse($kpis);
        $this->assertLessThan(strpos($html, 'id="faSheets"'), $kpis);
    }

    public function test_dashboard_shows_info_ticker_instead_of_room_filters(): void
    {
        config(['admin_spaces.developer_login' => 'zerragui']);
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->artisan('migrate')->assertSuccessful();

        $html = $this->withSession(['space_admin' => true, 'space_admin_login' => 'zerragui'])
            ->get('/admin')
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('class="dr-ticker" id="drTicker"', $html);
        $this->assertStringContainsString('function tickerItems(all,count)', $html);
        $this->assertStringNotContainsString('aria-label="Filtres chambres"', $html);
        $this->assertStringNotContainsString('id="drFiltToggle"', $html);
        $this->assertStringNotContainsString(", bienvenue</h2>", $html);
        $this->assertStringContainsString('dr-tk-live', $html);
        $this->assertStringContainsString("id:'dash-oeil'", $html);
        $this->assertStringContainsString('window.ajCanDashEye=function()', $html);
        $this->assertStringContainsString('Encaissements par type', $html);
        $this->assertStringContainsString('Balance séjours', $html);
        $this->assertStringNotContainsString('Clients, revenus', $html);
        $this->assertStringContainsString('id="kpiStatutSel"', $html);
        $this->assertStringContainsString('>Statuts</span>', $html);
        $this->assertStringContainsString('value="occupee">Occupées</option>', $html);
        $sel = strpos($html, 'id="kpiStatutSel"');
        $num = strpos($html, 'id="kpiStatut"');
        $this->assertNotFalse($sel);
        $this->assertNotFalse($num);
        $this->assertLessThan($num, $sel);
    }

    public function test_fiche_archive_filters_hotel_activity_by_day(): void
    {
        config(['admin_spaces.developer_login' => 'zerragui']);
        $before = $this->reservationsHash();

        $payload = $this->withSession(['space_admin' => true, 'space_admin_login' => 'zerragui'])
            ->getJson('/admin/api/fiche-archive?jour=2026-12-20')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('range', 'jour')
            ->json();

        foreach (['recettes', 'etats_commande', 'bons', 'reglements_achats'] as $key) {
            $this->assertIsArray($payload[$key] ?? null);
            foreach ($payload[$key] as $row) {
                $this->assertSame('2026-12-20', substr((string) ($row['date'] ?? ''), 0, 10));
            }
        }

        $this->assertSame($before, $this->reservationsHash());
    }
}
