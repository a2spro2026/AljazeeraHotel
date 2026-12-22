<?php

namespace Tests\Feature;

use Tests\TestCase;

class RestauAppTest extends TestCase
{
    public function test_carte_feed_est_publique_et_complete(): void
    {
        $res = $this->getJson('/restau-aljazeera/carte.json');
        $res->assertOk();
        $json = $res->json();

        $this->assertNotEmpty($json['version']);
        $this->assertGreaterThan(100, $json['count']);
        $this->assertCount(8, $json['universes']);
        $first = $json['universes'][0]['groups'][0];
        $this->assertArrayHasKey('gallery', $first);
        $this->assertArrayHasKey('prix', $first['items'][0]);
        $this->assertStringStartsWith('http', $first['photo']);
    }

    public function test_lien_court_et_apercu_de_partage(): void
    {
        $this->get('/restau?utm_source=whatsapp')
            ->assertStatus(301)
            ->assertRedirect(route('restau.app').'?utm_source=whatsapp');

        $this->get('/restau-aljazeera')
            ->assertOk()
            ->assertSee('property="og:image"', false)
            ->assertSee('/images/restau/share.jpg', false)
            ->assertSee('id="share"', false);
        $this->assertFileExists(public_path('images/restau/share.jpg'));
    }

    public function test_page_installation_et_lien_a_envoyer(): void
    {
        $this->get('/app-restau?utm_source=whatsapp')
            ->assertStatus(301)
            ->assertRedirect(route('restau.install').'?utm_source=whatsapp');

        $this->get('/restau-aljazeera/installer')
            ->assertOk()
            ->assertSee('restau-aljazeera.webmanifest', false)
            ->assertSee('/images/restau/share-app.jpg', false)
            ->assertSee('id="installBtn"', false)
            ->assertSee('beforeinstallprompt', false);

        $this->get('/restau-aljazeera')
            ->assertOk()
            ->assertSee('data-url="'.route('restau.install.short').'"', false);

        $this->get('/')
            ->assertSee(route('restau.install'), false)
            ->assertDontSee('site.webmanifest', false)
            ->assertDontSee('AJ Direction', false);

        $this->get('/restau-aljazeera')
            ->assertSee('id="install"', false)
            ->assertSee('class="quick"', false)
            ->assertSee('window.RestauInstall', false);

        $this->get('/restau-aljazeera?source=app')
            ->assertOk()
            ->assertSee('<body class="is-app">', false)
            ->assertSee('id="install" hidden', false);

        $this->get('/restau-aljazeera/installer?source=app')
            ->assertRedirect(route('restau.app').'?source=app');
        $this->assertFileExists(public_path('images/restau/share-app.jpg'));
        $this->assertFileExists(public_path('images/restau/qr-app.png'));
        $this->assertFileExists(public_path('images/restau/icon-maskable-512.png'));
        $this->get('/restau-aljazeera.webmanifest')
            ->assertOk()
            ->assertJsonFragment(['purpose' => 'maskable'])
            ->assertJsonPath('scope', '/restau-aljazeera');
    }

    public function test_page_manifeste_et_service_worker(): void
    {
        $this->get('/restau-aljazeera')
            ->assertOk()
            ->assertSee('restau-aljazeera.webmanifest', false)
            ->assertSee('Installer l’application', false);

        $manifest = $this->get('/restau-aljazeera.webmanifest');
        $manifest->assertOk();
        $m = $manifest->json();
        $this->assertSame('/restau-aljazeera', $m['scope']);
        $this->assertSame('standalone', $m['display']);
        $this->assertNotSame('/app/direction', $m['id']);

        $this->get('/restau-aljazeera-sw.js')
            ->assertOk()
            ->assertHeader('Service-Worker-Allowed', '/restau-aljazeera');
    }

    public function test_app_direction_separee_de_app_restaurant(): void
    {
        $direction = json_decode(file_get_contents(public_path('site.webmanifest')), true);
        $restau = $this->get('/restau-aljazeera.webmanifest')->json();

        $this->assertSame('/admin', $direction['scope']);
        $this->assertSame('/admin-app', $direction['start_url']);
        $this->assertStringStartsWith($direction['scope'], $direction['start_url']);
        $this->assertStringStartsNotWith($direction['scope'], $restau['scope']);
        $this->assertStringStartsNotWith($restau['scope'], $direction['scope']);

        $this->get('/admin-app')->assertOk();
        $this->get('/app/direction?logout=1')->assertRedirect('/admin-app?logout=1');
        $this->post('/espace/admin/logout')->assertRedirect('/admin-app?logout=1');
    }

    public function test_routes_publiques_sans_cookie(): void
    {
        foreach (['/restau-aljazeera', '/restau-aljazeera/carte.json', '/restau-aljazeera.webmanifest', '/restau-aljazeera-sw.js'] as $url) {
            $this->assertCount(0, $this->get($url)->headers->getCookies(), $url);
        }
    }
}
