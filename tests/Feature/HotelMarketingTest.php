<?php

namespace Tests\Feature;

use App\Support\HotelMarketing;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HotelMarketingTest extends TestCase
{
    protected function tearDown(): void
    {
        if (File::exists(HotelMarketing::path())) {
            File::delete(HotelMarketing::path());
        }
        if (File::isDirectory(HotelMarketing::dir())) {
            File::deleteDirectory(HotelMarketing::dir());
        }
        parent::tearDown();
    }

    /** @return array<string, mixed> */
    private function direction(): array
    {
        return [
            'space_admin' => true,
            'space_admin_login' => 'chef',
            'space_admin_profil' => 'Direction',
            'space_admin_auth' => null,
        ];
    }

    public function test_reception_cannot_read_marketing(): void
    {
        $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'recep.mkt',
            'space_admin_profil' => 'Réception',
            'space_admin_auth' => ['ch-reservations' => ['voir' => true]],
        ])->getJson('/admin/api/marketing')->assertForbidden();
    }

    public function test_library_publish_and_ads_stay_honest_without_connected_accounts(): void
    {
        Http::fake();
        $session = $this->direction();

        $upload = $this->withSession($session)->post('/admin/api/marketing/biblio', [
            'title' => 'Offre week-end',
            'file' => UploadedFile::fake()->image('offre.jpg', 40, 40),
        ], ['Accept' => 'application/json']);

        $upload->assertOk()->assertJsonPath('item.status', 'pret');
        $mediaId = $upload->json('item.id');

        $campaign = $this->withSession($session)->postJson('/admin/api/marketing/diffusion', [
            'media_id' => $mediaId,
            'title' => 'Offre week-end',
            'text' => 'Réservez sur WhatsApp',
            'channels' => ['facebook'],
            'whatsapp' => '212600000000',
            'ads' => true,
            'budget' => 250,
        ])->assertOk();

        $campaignId = $campaign->json('campaign.id');

        $this->withSession($session)->postJson('/admin/api/marketing/diffusion/'.$campaignId.'/publier')
            ->assertStatus(422)
            ->assertJsonPath('message', 'Facebook : page non connectée.');

        $this->withSession($session)->getJson('/admin/api/marketing')
            ->assertOk()
            ->assertJsonPath('library.0.status', 'pret')
            ->assertJsonPath('campaigns.0.status', 'attente')
            ->assertJsonPath('expenses', [])
            ->assertJsonPath('spent', 0);

        $this->withSession($session)->postJson('/admin/api/marketing/diffusion/'.$campaignId.'/ads')
            ->assertStatus(422)
            ->assertJsonPath('message', 'Connectez le compte Facebook Ads avant de payer. Le lancement est noté dans Bal/Pub, sans débit.');

        $overview = $this->withSession($session)->getJson('/admin/api/marketing')->assertOk();
        $this->assertSame('prevu', $overview->json('expenses.0.status'));
        $this->assertEquals(0, $overview->json('expenses.0.paid'));
        $this->assertEquals(0, $overview->json('spent'));

        $expenseId = $overview->json('expenses.0.id');
        $this->withSession($session)->postJson('/admin/api/marketing/balance/'.$expenseId.'/payer', [
            'amount' => 250,
        ])->assertOk()->assertJsonPath('spent', 250);

        Http::assertNothingSent();
    }

    public function test_connection_tokens_are_not_returned(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['id' => '123', 'name' => 'Page'], 200),
        ]);
        $session = $this->direction();

        $this->withSession($session)->postJson('/admin/api/marketing/connexion', [
            'facebook_page_id' => '123',
            'facebook_token' => 'secret-facebook-token',
            'ads_account_id' => 'act_1',
            'ads_token' => 'secret-ads-token',
            'whatsapp' => '212600000000',
        ])->assertOk()
            ->assertJsonPath('connection.facebook_ready', true)
            ->assertJsonPath('connection.ads_ready', true)
            ->assertJsonMissing(['facebook_token' => 'secret-facebook-token'])
            ->assertJsonMissing(['ads_token' => 'secret-ads-token']);

        $raw = File::get(HotelMarketing::path());
        $this->assertStringNotContainsString('secret-facebook-token', $raw);
        $this->assertStringNotContainsString('secret-ads-token', $raw);
    }
}
