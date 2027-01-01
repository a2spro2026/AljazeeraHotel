<?php

namespace Tests\Feature;

use App\Support\HotelPresence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PointageFeuilleTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2099-01-15';

    private ?string $original = null;

    protected function setUp(): void
    {
        parent::setUp();
        $path = HotelPresence::path();
        $this->original = is_file($path) ? (string) file_get_contents($path) : null;
    }

    protected function tearDown(): void
    {
        $path = HotelPresence::path();
        if ($this->original === null) {
            @unlink($path);
        } else {
            file_put_contents($path, $this->original);
        }
        parent::tearDown();
    }

    private function responsable(): array
    {
        return [
            'space_admin' => true,
            'space_admin_login' => 'resp',
            'space_admin_nom' => 'Responsable',
            'space_admin_profil' => 'Réception',
            'space_admin_auth' => ['pers-pointage' => ['saisir' => true, 'modifier' => true, 'voir' => true]],
        ];
    }

    private function direction(): array
    {
        return [
            'space_admin' => true,
            'space_admin_login' => 'dir',
            'space_admin_nom' => 'Directeur',
            'space_admin_profil' => 'Direction',
            'space_admin_auth' => null,
        ];
    }

    private function pointer(array $session, string $peId, array $extra)
    {
        return $this->withSession($session)->postJson('/admin/api/presence/pointage', array_merge([
            'peId' => $peId,
            'nom' => 'Agent '.$peId,
            'date' => self::DATE,
        ], $extra));
    }

    private function rowFor(array $json, string $peId): ?array
    {
        foreach ($json['entries'] ?? [] as $row) {
            if (($row['peId'] ?? '') === $peId && ($row['date'] ?? '') === self::DATE) {
                return $row;
            }
        }

        return null;
    }

    public function test_absence_sans_heure_et_presence_avec_heure(): void
    {
        $abs = $this->pointer($this->responsable(), 'Pe9001', ['statut' => 'absent', 'arrivee' => '08:00'])->assertOk()->json();
        $row = $this->rowFor($abs, 'Pe9001');
        $this->assertSame('absent', $row['statut']);
        $this->assertNull($row['arrivee']);

        $this->pointer($this->responsable(), 'Pe9002', ['statut' => 'present'])->assertStatus(422);

        $ok = $this->pointer($this->responsable(), 'Pe9002', ['statut' => 'retard', 'arrivee' => '09:40'])->assertOk()->json();
        $this->assertSame('retard', $this->rowFor($ok, 'Pe9002')['statut']);
        $this->assertSame(self::DATE.'T09:40:00+01:00', $this->rowFor($ok, 'Pe9002')['arrivee']);
    }

    public function test_cloture_refusee_tant_que_quelquun_nest_pas_pointe(): void
    {
        $this->pointer($this->responsable(), 'Pe9001', ['statut' => 'present', 'arrivee' => '08:00'])->assertOk();

        $this->withSession($this->responsable())
            ->postJson('/admin/api/presence/cloture', ['date' => self::DATE, 'peIds' => ['Pe9001', 'Pe9002']])
            ->assertStatus(422)
            ->assertJsonPath('missing', ['Pe9002']);

        $this->pointer($this->responsable(), 'Pe9002', ['statut' => 'autre'])->assertOk();

        $closed = $this->withSession($this->responsable())
            ->postJson('/admin/api/presence/cloture', ['date' => self::DATE, 'peIds' => ['Pe9001', 'Pe9002']])
            ->assertOk()
            ->json();
        $info = $closed['closed'][self::DATE];
        $this->assertSame(2, $info['effectif']);
        $this->assertSame('Responsable', $info['parNom']);
        $this->assertMatchesRegularExpression('/^POI\d{4}$/', $info['ref']);
        $this->assertSame('jeudi', $info['jour']);
        $this->assertFalse($info['vuDirection']);
        $this->assertTrue(HotelPresence::isClosed(self::DATE));
    }

    public function test_reference_suivante_et_feuille_vue_par_la_direction(): void
    {
        $this->pointer($this->responsable(), 'Pe9001', ['statut' => 'repos'])->assertOk();
        $first = $this->withSession($this->responsable())
            ->postJson('/admin/api/presence/cloture', ['date' => self::DATE, 'peIds' => ['Pe9001']])
            ->assertOk()->json('closed.'.self::DATE.'.ref');

        $next = '2099-01-16';
        $this->withSession($this->responsable())->postJson('/admin/api/presence/pointage', [
            'peId' => 'Pe9001', 'nom' => 'Agent', 'date' => $next, 'statut' => 'repos',
        ])->assertOk();
        $second = $this->withSession($this->responsable())
            ->postJson('/admin/api/presence/cloture', ['date' => $next, 'peIds' => ['Pe9001']])
            ->assertOk()->json('closed.'.$next.'.ref');
        $this->assertSame((int) substr($first, 3) + 1, (int) substr($second, 3));

        $this->withSession($this->responsable())
            ->postJson('/admin/api/presence/vu', ['date' => self::DATE])
            ->assertForbidden();
        $this->withSession($this->direction())
            ->postJson('/admin/api/presence/vu', ['date' => self::DATE])
            ->assertOk()
            ->assertJsonPath('closed.'.self::DATE.'.vuDirection', true);
    }

    public function test_journee_cloturee_corrigee_seulement_par_la_direction_avec_trace(): void
    {
        $this->pointer($this->responsable(), 'Pe9001', ['statut' => 'present', 'arrivee' => '08:00'])->assertOk();
        $this->withSession($this->responsable())
            ->postJson('/admin/api/presence/cloture', ['date' => self::DATE, 'peIds' => ['Pe9001']])
            ->assertOk();

        $this->pointer($this->responsable(), 'Pe9001', ['statut' => 'absent'])->assertStatus(423);

        $fixed = $this->pointer($this->direction(), 'Pe9001', ['statut' => 'retard', 'arrivee' => '08:45'])->assertOk()->json();
        $row = $this->rowFor($fixed, 'Pe9001');
        $this->assertSame('retard', $row['statut']);
        $this->assertCount(1, $row['corrections']);
        $this->assertSame('present', $row['corrections'][0]['avant']['statut']);
        $this->assertSame('Directeur', $row['corrections'][0]['par']);
    }

    public function test_page_affiche_la_feuille_de_presence(): void
    {
        $this->withSession($this->direction())
            ->get('/admin')
            ->assertOk()
            ->assertSee('id="ajPtBtn"', false)
            ->assertSee('id="ptOverlay"', false)
            ->assertSee('id="ptRef"', false)
            ->assertSee('id="ptCloture"', false)
            ->assertSee('id="phBody"', false)
            ->assertSee('<th>Nom complet</th><th>Profil</th><th>Arrivée</th><th>Heure</th><th>Départ</th><th>Heure</th><th>Statut</th><th>Remarque</th>', false)
            ->assertSee('window.POINTAGE?.fillLists?.();', false)
            ->assertSee('Une feuille clôturée garde les personnes déjà pointées', false)
            ->assertSee('all[i]={...all[i],_deleted:true};', false)
            ->assertSee('const load=()=>loadAll().filter(p=>p&&!p._deleted);', false)
            ->assertSee('id="phDrawer"', false)
            ->assertSee('<th>Réf Poin</th>', false)
            ->assertDontSee('id="pt_nom"', false);
    }

    public function test_icone_pointage_masquee_sans_droit(): void
    {
        $res = $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'menage',
            'space_admin_profil' => 'Ménage',
            'space_admin_auth' => ['ch-etat' => ['voir' => true]],
        ])->get('/admin');

        $res->assertOk();
        $this->assertMatchesRegularExpression('/id="ajPtWrap"\s+hidden/', $res->getContent());
    }
}
