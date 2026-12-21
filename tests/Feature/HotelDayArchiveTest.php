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
