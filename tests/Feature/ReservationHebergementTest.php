<?php

namespace Tests\Feature;

use App\Support\HotelState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationHebergementTest extends TestCase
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

    public function test_hebergement_affiche_ref_reser_code_prest_et_restauration(): void
    {
        $html = $this->withSession($this->direction)->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('<label>Source</label>', $html);
        $this->assertStringContainsString('id="rf_ref_manuelle"', $html);
        $this->assertStringContainsString('<label>Réf/Réser</label>', $html);
        $this->assertStringContainsString('id="rf_code_prest"', $html);
        $this->assertStringContainsString('<label>Code Prest</label>', $html);
        $this->assertStringContainsString('<label>Pers</label>', $html);
        $this->assertStringContainsString('<label class="rf-restau">Restau</label>', $html);
        $this->assertStringContainsString("label:'+ déjeuner'", $html);
        $this->assertStringNotContainsString('<label>Restauration</label>', $html);
        $this->assertStringNotContainsString('<label>Personnes</label><input type="number" id="rf_personnes"', $html);
        $this->assertStringContainsString('refManuelle:', $html);
        $this->assertStringContainsString('codePrest:', $html);
        $this->assertStringNotContainsString('<label>Référence manuelle</label>', $html);
        $this->assertStringNotContainsString('<label>Formules</label>', $html);
        $this->assertStringNotContainsString('id="rf_sous"', $html);
        $this->assertStringContainsString('.rf-meal.m-petit-dej.is-on', $html);
        $this->assertStringContainsString('.rf-meal.m-dej.is-on', $html);
        $this->assertStringContainsString('.rf-meal.m-diner.is-on', $html);

        $this->assertSame(1, preg_match('#<section class="panel" id="ch-occupees">.*?<thead>\s*<tr>(.*?)</tr>#s', $html, $occ));
        preg_match_all('#<th[^>]*>([^<]+)</th>#', $occ[1], $occCols);
        $this->assertContains('Réf/Réser', $occCols[1]);
        $this->assertContains('Code Prest', $occCols[1]);
        $this->assertContains('Source', $occCols[1]);
        $this->assertSame(21, count($occCols[1]));

        $this->assertSame(1, preg_match('#<section class="panel" id="adm-archive">.*?<thead>\s*<tr>(.*?)</tr>#s', $html, $arch));
        preg_match_all('#<th[^>]*>([^<]+)</th>#', $arch[1], $archCols);
        $this->assertContains('Réf/Réser', $archCols[1]);
        $this->assertContains('Code Prest', $archCols[1]);
        $this->assertContains('Source', $archCols[1]);
        $this->assertContains('Restauration', $archCols[1]);
        $this->assertSame(30, count($archCols[1]));

        $this->assertSame(1, preg_match('#<table id="fc_table">.*?<tr>(.*?)</tr>#s', $html, $fc));
        preg_match_all('#<th[^>]*>([^<]+)</th>#', $fc[1], $fcCols);
        $this->assertContains('Réf/Réser', $fcCols[1]);
        $this->assertContains('Code Prest', $fcCols[1]);
        $this->assertContains('Source', $fcCols[1]);
        $this->assertSame(22, count($fcCols[1]));
        $this->assertStringContainsString('id="fc_ref_manuelle"', $html);
        $this->assertStringContainsString('id="fc_code_prest"', $html);

        $this->assertStringContainsString('<label>Origine</label><select id="mp_origine">', $html);
    }
}
