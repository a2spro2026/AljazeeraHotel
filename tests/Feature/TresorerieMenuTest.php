<?php

namespace Tests\Feature;

use App\Support\HotelState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TresorerieMenuTest extends TestCase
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

    public function test_tresorerie_a_quatre_pages_dans_l_ordre_demande(): void
    {
        $html = $this->withSession($this->direction)->get('/admin')->assertOk()->getContent();

        $this->assertSame(1, preg_match('#<div class="sb-sub" id="monSub">(.*?)</div>\s*</div>#s', $html, $m));
        preg_match_all('#data-target="([^"]+)"><span class="sb-dot"></span><span class="lbl">([^<]+)</span>#', $m[1], $items, PREG_SET_ORDER);

        $this->assertSame([
            ['mon-tresorerie', 'Suivi monétaire'],
            ['mon-partenaire', 'Suivi E/ Partenaire'],
            ['mon-avances', 'Suivi Avan/Perso'],
            ['mon-caisse', 'Etat Caisse'],
            ['mon-arch-jour', 'Arch/jour'],
        ], array_map(fn ($i) => [$i[1], $i[2]], $items));

        foreach (['mon-tresorerie', 'mon-partenaire', 'mon-avances', 'mon-caisse', 'mon-arch-jour'] as $id) {
            $this->assertMatchesRegularExpression('#<section class="panel[^"]*" id="'.$id.'">#', $html, $id);
        }
        foreach (['mon-caisse'] as $id) {
            $this->assertStringContainsString('data-for="'.$id.'"', $html, $id);
        }
        $this->assertStringNotContainsString('id="mon-salaires"', $html);
        $this->assertStringNotContainsString('id="mon-charges"', $html);
        $this->assertStringNotContainsString('Archive séjours', $html);
        $this->assertStringContainsString('<span class="lbl">Trésorerie</span>', $html);
        $this->assertMatchesRegularExpression('#<span class="lbl">Trésorerie</span>\s*<span class="sb-badge">5</span>#', $html);
        $this->assertStringContainsString('<th>Date</th>', $html);
        $this->assertStringContainsString('id="archSejTable"', $html);
    }

    public function test_suivi_monetaire_affiche_recherche_tableau_et_saisie(): void
    {
        $html = $this->withSession($this->direction)->get('/admin')->assertOk()->getContent();

        foreach (['msMonth', 'msBenefQ', 'msMntQ', 'msTypeQ', 'msAdd', 'msModal', 'ms_tbody'] as $id) {
            $this->assertStringContainsString('id="'.$id.'"', $html, $id);
        }
        $this->assertSame(1, preg_match('#<table id="ms_table">.*?<tr>(.*?)</tr>#s', $html, $head));
        preg_match_all('#<th[^>]*>([^<]+)</th>#', $head[1], $cols);
        $this->assertSame(
            ['Date', 'N°', 'Description', 'Bénéficiaire', 'Type', 'Montant', 'N° Rég', 'Bnq', 'Nom tiré', 'Date encaiss', 'Remarque', 'Action'],
            $cols[1]
        );
    }

    public function test_panneau_de_saisie_dans_l_ordre_demande(): void
    {
        $html = $this->withSession($this->direction)->get('/admin')->assertOk()->getContent();

        $this->assertSame(1, preg_match('#<div class="ms-form">(.*?)</div>\s*<datalist#s', $html, $m));
        preg_match_all('#<label>([^<]+)</label><(?:input|select|textarea)[^>]*\bid="([^"]+)"#', $m[1], $f, PREG_SET_ORDER);

        $this->assertSame([
            ['Date', 'ms_date'], ['N°', 'ms_num'], ['Source', 'ms_source'],
            ['Description', 'ms_desc'],
            ['Bénéficiaire', 'ms_benef'], ['Montant', 'ms_montant'], ['Type', 'ms_type'],
            ['N° Rég', 'ms_reg'], ['Bnq', 'ms_bnq'], ['Nom tiré', 'ms_tire'], ['Date encaiss', 'ms_encaiss'],
            ['Remarque', 'ms_rem'],
        ], array_map(fn ($x) => [$x[1], $x[2]], $f));

        $this->assertMatchesRegularExpression('#id="msSaveBtn">Valider</button>\s*<button[^>]*id="msCloseBtn">Fermer</button>#', $html);
        $this->assertStringContainsString("const SOURCES=['Caisse','Cmpt Ste','Cmpt Pers'];", $html);
        $this->assertStringContainsString("const BANK_FIELDS=['ms_reg','ms_bnq','ms_tire','ms_encaiss'];", $html);
        $this->assertStringContainsString(':is(#msModal,#mpModal,#maModal) .field.is-na input', $html);
    }

    public function test_suivi_partenaire_cartes_recherche_tableau_et_saisie(): void
    {
        $html = $this->withSession($this->direction)->get('/admin')->assertOk()->getContent();

        $this->assertSame(1, preg_match('#<section class="panel[^"]*" id="mon-partenaire">(.*?)</section>#s', $html, $p));
        preg_match_all('#<div class="bc-lbl">([^<]+)</div>#', $p[1], $kpi);
        $this->assertSame(['Montant total', 'Montant payé', 'Solde'], $kpi[1]);
        foreach (['mpMonth', 'mpPartQ', 'mpAdd', 'mpModal', 'mp_tbody', 'mpLines', 'mp_solde'] as $id) {
            $this->assertStringContainsString('id="'.$id.'"', $p[1], $id);
        }
        $this->assertSame(1, preg_match('#<table id="mp_table">.*?<tr>(.*?)</tr>#s', $p[1], $head));
        preg_match_all('#<th[^>]*>([^<]+)</th>#', $head[1], $cols);
        $this->assertSame(['Réf', 'Nom Partenaire', 'Nbrs Client', 'Montant total', 'Montant payé', 'Solde', 'Action'], $cols[1]);

        preg_match_all('#<label>([^<]+)</label><(?:input|select)[^>]*\bid="(mp_[a-z]+)"#', $p[1], $f, PREG_SET_ORDER);
        $this->assertSame(
            [['Date', 'mp_date'], ['Origine', 'mp_origine'], ['Nbrs client', 'mp_nb'], ['Montant total', 'mp_total'], ['Solde', 'mp_solde']],
            array_map(fn ($x) => [$x[1], $x[2]], $f)
        );
        $this->assertMatchesRegularExpression('#id="mp_total"[^>]*readonly#', $p[1]);
        $this->assertMatchesRegularExpression('#id="mpSaveBtn">Valider</button>\s*<button[^>]*id="mpCloseBtn">Fermer</button>#', $p[1]);
        $this->assertStringNotContainsString('data-for="mon-partenaire"', $html);
    }

    public function test_suivi_partenaire_enregistre_et_reserve_a_la_page(): void
    {
        $row = ['id' => 'MP0001', 'ref' => 'EP0001', 'date' => '2026-12-22', 'mois' => '2026-12', 'origine' => 'booking', 'nb' => 3, 'total' => 2400,
            'paiements' => [['montant' => 1000, 'type' => 'Virement', 'reg' => 'V1'], ['montant' => 400, 'type' => 'Espèces']], 'paye' => 1400, 'solde' => 1000];

        $this->withSession($this->direction)
            ->postJson('/admin/api/state', ['keys' => ['aj_mon_partenaire' => [$row]]])
            ->assertOk();

        $keys = $this->withSession($this->direction)->getJson('/admin/api/state')->assertOk()->json('keys');
        $this->assertSame('EP0001', $keys['aj_mon_partenaire'][0]['ref']);
        $this->assertCount(2, $keys['aj_mon_partenaire'][0]['paiements']);
        $this->assertEquals(1000, $keys['aj_mon_partenaire'][0]['solde']);

        $reception = ['space_admin' => true, 'space_admin_login' => 'recep.x', 'space_admin_profil' => 'Réception', 'space_admin_auth' => ['ch-reservations' => ['voir' => true]]];
        $keys = $this->withSession($reception)->getJson('/admin/api/state')->assertOk()->json('keys');
        $this->assertArrayNotHasKey('aj_mon_partenaire', (array) $keys);
    }

    public function test_suivi_avances_cartes_recherche_tableau_et_saisie(): void
    {
        $html = $this->withSession($this->direction)->get('/admin')->assertOk()->getContent();

        $this->assertSame(1, preg_match('#<section class="panel[^"]*" id="mon-avances">(.*?)</section>#s', $html, $p));
        preg_match_all('#<div class="bc-lbl">([^<]+)</div>#', $p[1], $kpi);
        $this->assertSame(['Nbrs personnels', 'Total salaire', 'Total des avances'], $kpi[1]);
        preg_match_all('#<label>([^<]+)<input[^>]*id="(ma[A-Z][a-zA-Z]+)"#', $p[1], $flt, PREG_SET_ORDER);
        $this->assertSame([['Mois', 'maMonth'], ['Nom personnel', 'maNomQ'], ['Mnt avance', 'maMntQ']], array_map(fn ($x) => [$x[1], $x[2]], $flt));

        $this->assertSame(1, preg_match('#<table id="ma_table">.*?<tr>(.*?)</tr>#s', $p[1], $head));
        preg_match_all('#<th[^>]*>([^<]+)</th>#', $head[1], $cols);
        $this->assertSame(['ID', 'Nom personnel', 'Statut', 'Date début', 'Salaire', 'Avance', 'Reste à récupérer', 'Action'], $cols[1]);

        foreach (['ma_id', 'ma_statut', 'ma_debut', 'ma_salaire', 'ma_reste'] as $id) {
            $this->assertMatchesRegularExpression('#id="'.$id.'"[^>]*readonly#', $p[1], $id);
        }
        $this->assertMatchesRegularExpression('#id="maSaveBtn">Valider</button>\s*<button[^>]*id="maCloseBtn">Fermer</button>#', $p[1]);
        $this->assertStringNotContainsString('data-for="mon-avances"', $html);
    }

    public function test_suivi_avances_enregistre_et_lit_la_liste_du_personnel(): void
    {
        $this->withSession($this->direction)->postJson('/admin/api/state', ['keys' => [
            'aj_pers' => [['id' => 'Pe0001', 'nom' => 'Amina', 'profil' => 'Réception', 'remu' => '3000.00', 'debut' => '2025-03-01']],
            'aj_mon_avances' => [['id' => 'AV0001', 'persId' => 'Pe0001', 'mois' => '2026-12', 'avances' => [['date' => '2026-12-05', 'montant' => 500], ['date' => '2026-12-15', 'montant' => 700]], 'total' => 1200]],
        ]])->assertOk();

        $keys = $this->withSession($this->direction)->getJson('/admin/api/state')->assertOk()->json('keys');
        $this->assertCount(2, $keys['aj_mon_avances'][0]['avances']);
        $this->assertEquals(1200, $keys['aj_mon_avances'][0]['total']);

        $caissier = ['space_admin' => true, 'space_admin_login' => 'caisse.x', 'space_admin_profil' => 'Comptabilité',
            'space_admin_auth' => ['mon-avances' => ['voir' => true, 'saisir' => true]]];
        $keys = (array) $this->withSession($caissier)->getJson('/admin/api/state')->assertOk()->json('keys');
        $this->assertArrayHasKey('aj_mon_avances', $keys);
        $this->assertArrayHasKey('aj_pers', $keys);
        $this->withSession($caissier)->postJson('/admin/api/state', ['keys' => ['aj_pers' => [['id' => 'Pe0001', 'nom' => 'Pirate', 'remu' => '99999']]]]);
        $keys = $this->withSession($this->direction)->getJson('/admin/api/state')->assertOk()->json('keys');
        $this->assertSame('Amina', $keys['aj_pers'][0]['nom'], 'lecture seule de la liste du personnel');

        $reception = ['space_admin' => true, 'space_admin_login' => 'recep.x', 'space_admin_profil' => 'Réception', 'space_admin_auth' => ['ch-reservations' => ['voir' => true]]];
        $keys = (array) $this->withSession($reception)->getJson('/admin/api/state')->assertOk()->json('keys');
        $this->assertArrayNotHasKey('aj_mon_avances', $keys);
        $this->assertArrayNotHasKey('aj_pers', $keys);
    }

    public function test_operations_enregistrees_et_reservees_a_la_page(): void
    {
        $row = ['id' => 'MS0001', 'num' => 'SM0001', 'date' => '2026-12-22', 'benef' => 'Fournisseur A', 'type' => 'Chèque', 'montant' => 1500];

        $this->withSession($this->direction)
            ->postJson('/admin/api/state', ['keys' => ['aj_mon_suivi' => [$row]]])
            ->assertOk();

        $this->withSession($this->direction)
            ->postJson('/admin/api/state', ['keys' => ['aj_mon_suivi' => [['id' => 'MS0002', 'num' => 'SM0002', 'date' => '2026-12-23', 'montant' => 200]]]])
            ->assertOk();

        $keys = $this->withSession($this->direction)->getJson('/admin/api/state')->assertOk()->json('keys');
        $this->assertSame(['MS0001', 'MS0002'], array_column($keys['aj_mon_suivi'], 'id'));
        $this->assertEquals([1500, 200], array_column($keys['aj_mon_suivi'], 'montant'));
        $this->assertSame('Chèque', $keys['aj_mon_suivi'][0]['type']);

        $reception = ['space_admin' => true, 'space_admin_login' => 'recep.x', 'space_admin_profil' => 'Réception', 'space_admin_auth' => ['ch-reservations' => ['voir' => true]]];
        $keys = $this->withSession($reception)->getJson('/admin/api/state')->assertOk()->json('keys');
        $this->assertArrayNotHasKey('aj_mon_suivi', (array) $keys);
    }
}
