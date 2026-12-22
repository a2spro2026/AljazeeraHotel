<?php

namespace Tests\Feature;

use App\Models\HotelUser;
use App\Support\RestauCarte;
use App\Support\RestauOrders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestauOrderTest extends TestCase
{
    use RefreshDatabase;

    private function firstDish(): array
    {
        $plats = RestauCarte::orderable();
        if (! $plats) {
            $this->markTestSkipped('Aucun plat avec prix dans Carte Plats.');
        }
        $id = array_key_first($plats);

        return ['id' => $id] + $plats[$id];
    }

    private function restauSession(array $auth): array
    {
        HotelUser::create([
            'code' => 'Ut0150',
            'nom' => 'Resp Restau',
            'profil' => 'Restau',
            'login' => 'resp.restau',
            'password' => 'Secret1234',
            'autorisations' => $auth,
        ]);

        return [
            'space_admin' => true,
            'space_admin_login' => 'resp.restau',
            'space_admin_profil' => 'Restau',
        ];
    }

    public function test_commande_valide_avec_prix_calcule_par_le_serveur(): void
    {
        $dish = $this->firstDish();

        $res = $this->postJson('/restau-aljazeera/commande', [
            'nom' => 'Client Test',
            'tel' => '06 12 34 56 78',
            'mode' => 'sur_place',
            'lieu' => '7',
            'note' => 'Sans oignon',
            'items' => [['id' => $dish['id'], 'qty' => 2, 'prix' => 1]],
        ]);

        $res->assertCreated()->assertJsonPath('num', 'CMD-0001');
        $this->assertEquals($dish['prix'] * 2, $res->json('total'));
        $this->assertCount(0, $res->headers->getCookies());

        $order = RestauOrders::all()[0];
        $this->assertSame('nouvelle', $order['status']);
        $this->assertFalse($order['read']);
        $this->assertSame('7', $order['client']['lieu']);
        $this->assertSame(2, $order['items'][0]['qty']);
    }

    public function test_commande_refusee_si_infos_ou_plats_invalides(): void
    {
        $dish = $this->firstDish();

        $this->postJson('/restau-aljazeera/commande', [
            'nom' => 'Client', 'tel' => '0612345678', 'mode' => 'chambre',
            'items' => [['id' => $dish['id'], 'qty' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors('lieu');

        $this->postJson('/restau-aljazeera/commande', [
            'nom' => 'Client', 'tel' => '0612345678', 'mode' => 'emporter',
            'items' => [['id' => 'RP9999', 'qty' => 1]],
        ])->assertStatus(422);

        $this->assertSame([], RestauOrders::all());
    }

    public function test_cloche_reservee_au_compte_autorise(): void
    {
        $this->getJson('/admin/api/restau-orders')->assertForbidden();

        HotelUser::create([
            'code' => 'Ut0151', 'nom' => 'Recep', 'profil' => 'Réception', 'login' => 'recep.rc',
            'password' => 'Secret1234',
            'autorisations' => ['ch-etat' => ['voir' => true]],
        ]);
        $this->withSession(['space_admin' => true, 'space_admin_login' => 'recep.rc', 'space_admin_profil' => 'Réception'])
            ->getJson('/admin/api/restau-orders')->assertForbidden();
    }

    public function test_cloche_visible_dans_admin_pour_restau_seulement(): void
    {
        $session = $this->restauSession(['bell-restau' => ['voir' => true], 'restau-carte' => ['voir' => true]]);
        $html = $this->withSession($session)->get('/admin')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/id="ajRestauBellWrap"\s*>/', $html);

        HotelUser::create([
            'code' => 'Ut0152', 'nom' => 'Recep', 'profil' => 'Réception', 'login' => 'recep.bell',
            'password' => 'Secret1234',
            'autorisations' => ['ch-etat' => ['voir' => true], 'dashboard' => ['voir' => true]],
        ]);
        $html = $this->withSession(['space_admin' => true, 'space_admin_login' => 'recep.bell', 'space_admin_profil' => 'Réception'])
            ->get('/admin')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/id="ajRestauBellWrap"\s+hidden/', $html);
    }

    public function test_responsable_restau_voit_et_traite_la_commande(): void
    {
        $dish = $this->firstDish();
        $this->postJson('/restau-aljazeera/commande', [
            'nom' => 'Client', 'tel' => '0612345678', 'mode' => 'emporter',
            'items' => [['id' => $dish['id'], 'qty' => 1]],
        ])->assertCreated();

        $session = $this->restauSession(['bell-restau' => ['voir' => true]]);

        $list = $this->withSession($session)->getJson('/admin/api/restau-orders');
        $list->assertOk()->assertJsonPath('unread', 1);
        $id = $list->json('items.0.id');

        $this->withSession($session)->postJson('/admin/api/restau-orders/status', ['id' => $id, 'status' => 'en_preparation'])
            ->assertOk()
            ->assertJsonPath('item.status', 'en_preparation')
            ->assertJsonPath('unread', 0);

        $this->withSession($session)->getJson('/admin/api/restau-orders/history')->assertForbidden();
    }

    public function test_historique_clients_et_analyse_cmd_app(): void
    {
        $dish = $this->firstDish();
        $send = fn (string $tel, bool $optin) => $this->postJson('/restau-aljazeera/commande', [
            'nom' => 'Client '.$tel, 'tel' => $tel, 'mode' => 'emporter', 'optin' => $optin,
            'items' => [['id' => $dish['id'], 'qty' => 1]],
        ])->assertCreated();
        $send('0611111111', true);
        $send('0611111111', true);
        $send('0622222222', false);

        $session = $this->restauSession(['restau-cmd' => ['voir' => true, 'modifier' => true, 'imprimer' => true]]);
        $orders = \App\Models\RestauOrder::orderBy('id')->get();
        $this->withSession($session)->postJson('/admin/api/restau-orders/status', ['id' => $orders[0]->uuid, 'status' => 'servie'])->assertOk();
        $this->withSession($session)->postJson('/admin/api/restau-orders/remove', ['ids' => [$orders[0]->uuid]])->assertOk();

        $this->withSession($session)->getJson('/admin/api/restau-orders/history')
            ->assertOk()
            ->assertJsonCount(3, 'items')
            ->assertJsonPath('kpis.clients', 2);
        $this->assertEquals($dish['prix'], $this->withSession($session)->getJson('/admin/api/restau-orders/history')->json('kpis.ca'));

        $clients = collect($this->withSession($session)->getJson('/admin/api/restau-orders/clients')->assertOk()->json('items'));
        $fidele = $clients->firstWhere('key', '611111111');
        $this->assertSame(2, $fidele['orders']);
        $this->assertTrue($fidele['optin']);
        $this->assertFalse($clients->firstWhere('key', '622222222')['optin']);

        $this->withSession($session)->postJson('/admin/api/restau-orders/optout', ['key' => '611111111'])->assertOk();
        $clients = collect($this->withSession($session)->getJson('/admin/api/restau-orders/clients')->json('items'));
        $this->assertFalse($clients->firstWhere('key', '611111111')['optin']);

        $stats = $this->withSession($session)->getJson('/admin/api/restau-orders/stats?year='.now()->year)->assertOk()->json();
        $this->assertSame(3, $stats['months'][now()->month - 1]['count']);
        $this->assertSame(3, $stats['modes']['emporter']);
        $this->assertSame(2, $stats['kpis']['nouveaux']);
        $this->assertSame(1, $stats['kpis']['fideles']);
        $this->assertSame($dish['nom'], $stats['top'][0]['nom']);
    }
}
