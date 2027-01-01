<?php

namespace Tests\Feature;

use App\Models\HotelUser;
use App\Support\HotelMailConfig;
use App\Support\HotelPresence;
use App\Support\HotelReservations;
use App\Support\HotelState;
use App\Support\HotelStayArchive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class HotelStayArchiveTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/aj-arch-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($this->dir.'/app');
        $this->app->useStoragePath($this->dir);
        $this->travelTo(now('Africa/Casablanca')->setDate(2026, 12, 31)->setTime(10, 0));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_closed_hotel_day_creates_a_titled_pdf_and_lists_it(): void
    {
        $this->seedDay();

        HotelStayArchive::catchUp();

        $items = HotelStayArchive::list();
        $this->assertCount(1, $items);
        $this->assertSame('Archive journalier 01', $items[0]['title']);
        $this->assertSame('01', $items[0]['numero']);
        $this->assertSame('30/12/2026', $items[0]['date']);
        $this->assertStringContainsString('du 30/12/2026 09:00 au 31/12/2026 09:00', $items[0]['period']);

        $pdf = HotelStayArchive::pdfPath('2026-12-31');
        $this->assertNotNull($pdf);
        $bytes = File::get($pdf);
        $this->assertStringStartsWith('%PDF-1.4', $bytes);
        $this->assertStringContainsString('Archive journalier', $bytes);
        $this->assertStringContainsString('C-occup', $bytes);
        $this->assertStringContainsString('Balance s', $bytes);
        $this->assertStringContainsString('Etat caisse', $bytes);
        $this->assertStringContainsString('Etat cr', $bytes);
        $this->assertStringContainsString('Document Direction', $bytes);
        $this->assertStringContainsString('Synth', $bytes);
        $this->assertStringContainsString('Total pointage', $bytes);
        $this->assertGreaterThanOrEqual(6, substr_count($bytes, 'Total'));
        $this->assertGreaterThan(800, strlen($bytes));

        $this->withSession($this->direction())->getJson('/admin/api/archive-sejours')
            ->assertOk()
            ->assertJsonPath('items.0.title', 'Archive journalier 01')
            ->assertJsonPath('items.0.numero', '01')
            ->assertJsonPath('items.0.date', '30/12/2026');

        $this->withSession($this->direction())->get('/admin/api/archive-sejours/2026-12-31/voir')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->withSession($this->direction())->get('/admin/api/archive-sejours/2026-12-31')
            ->assertOk()
            ->assertDownload('Archive-journalier-2026-12-31.pdf');
    }

    public function test_created_pdf_is_emailed_to_direction(): void
    {
        Mail::fake();
        $this->seedDay();
        HotelUser::create([
            'code' => 'Ut9001',
            'nom' => 'Direction Test',
            'profil' => 'Direction',
            'login' => 'dir.arch',
            'password' => 'Secret1234',
            'email' => 'direction@hotel.test',
            'autorisations' => [],
        ]);
        HotelMailConfig::save([
            'enabled' => true,
            'host' => 'smtp.hotel.test',
            'port' => 587,
            'encryption' => 'tls',
            'username' => 'hotel',
            'password' => 'secret',
            'from_address' => 'hotel@hotel.test',
            'from_name' => 'Al Jazeera Hotel',
        ]);

        HotelStayArchive::catchUp();

        Mail::assertSent(\App\Mail\DirectionStayArchiveMail::class, function ($mail) {
            return $mail->hasTo('direction@hotel.test');
        });
        $this->assertTrue(HotelStayArchive::list()[0]['emailed']);
    }

    public function test_before_nine_the_open_day_is_not_closed_yet(): void
    {
        $this->travelTo(now('Africa/Casablanca')->setDate(2026, 12, 31)->setTime(8, 30));
        HotelStayArchive::catchUp();
        $items = HotelStayArchive::list();
        $this->assertCount(1, $items);
        $this->assertSame('2026-12-30', $items[0]['id']);
    }

    private function seedDay(): void
    {
        File::put(HotelReservations::path(), json_encode([
            'resas' => [],
            'log' => [[
                'uid' => 'u1', 'id' => 'R1', 'ref' => 'R1', 'num' => '101', 'nom' => 'Client Test',
                'date' => '2026-12-30', 'depart' => '2026-12-31', 'validated' => true,
                'statusChambre' => 'terminee', 'montant' => 400, 'paye' => 400, 'solde' => 0,
                'closedAt' => strtotime('2026-12-30 18:00:00') * 1000,
            ], [
                'uid' => 'u2', 'id' => 'R2', 'ref' => 'R2', 'num' => '102', 'nom' => 'Client Solde',
                'date' => '2026-12-30', 'depart' => '2027-01-02', 'validated' => true,
                'statusChambre' => 'occupee', 'montant' => 500, 'paye' => 100, 'solde' => 400,
            ]],
            'statuses' => [],
        ]));
        File::put(HotelState::path(), json_encode(['keys' => [
            'aj_bons' => [['id' => 'B1', 'num' => 'BA1', 'date' => '2026-12-30', 'frnsNom' => 'Fournisseur', 'total' => 80]],
            'aj_restau_recettes' => [['id' => 'C1', 'num' => 'RC1', 'date' => '2026-12-30', 'montant' => 120]],
            'aj_fact_clt' => [['id' => 'F1', 'num' => 'FC-2026-1', 'date' => '2026-12-30', 'nom' => 'Client Test', 'ttc' => 400, 'statut' => 'créée']],
            'aj_cfg_hotel' => ['email' => ''],
        ], 'timestamps' => []]));
        File::put(HotelPresence::path(), json_encode(['entries' => [[
            'id' => 'p1', 'date' => '2026-12-30', 'nom' => 'Personnel', 'statut' => 'present',
            'arrivee' => '08:00', 'depart' => '16:00',
        ]]]));
    }

    /** @return array<string, mixed> */
    private function direction(): array
    {
        return [
            'space_admin' => true,
            'space_admin_login' => 'dir.arch',
            'space_admin_profil' => 'Direction',
            'space_admin_auth' => null,
        ];
    }
}
