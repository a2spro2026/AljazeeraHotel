<?php

namespace Tests\Feature;

use App\Support\HotelAppreciations;
use App\Support\HotelReservations;
use App\Support\HotelState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class HotelAppreciationTest extends TestCase
{
    use RefreshDatabase;

    private ?string $backup = null;

    private function reservationsHash(): string
    {
        $path = HotelReservations::path();

        return is_file($path) ? (string) md5_file($path) : '';
    }

    protected function setUp(): void
    {
        parent::setUp();
        $path = HotelAppreciations::path();
        $this->backup = File::exists($path) ? File::get($path) : null;
        File::put($path, json_encode(['rooms' => [], 'comments' => []], JSON_PRETTY_PRINT));
    }

    protected function tearDown(): void
    {
        $path = HotelAppreciations::path();
        if ($this->backup === null) {
            if (File::exists($path)) {
                File::delete($path);
            }
        } else {
            File::put($path, $this->backup);
        }
        if (File::exists($path.'.lock')) {
            File::delete($path.'.lock');
        }
        parent::tearDown();
    }

    public function test_guest_can_like_a_room_once_and_see_the_count(): void
    {
        $rooms = HotelState::publicRooms();
        $this->assertNotEmpty($rooms);
        $num = (string) $rooms[0]['num'];
        $before = $this->reservationsHash();

        $this->get('/')->assertOk()->assertSee('data-room-like="'.$num.'"', false);
        $this->get('/')
            ->assertDontSee('Messages des visiteurs', false)
            ->assertDontSee('id="ajGuestVoice"', false)
            ->assertDontSee('la suite était impeccable', false);
        $this->get('/chambres')
            ->assertOk()
            ->assertSee('Messages des visiteurs', false)
            ->assertSee('WhatsApp', false)
            ->assertSee('Instagram', false)
            ->assertSee('SMS', false)
            ->assertSee('Darija', false)
            ->assertSee('la suite était impeccable', false)
            ->assertSee('aj-tone-green', false)
            ->assertSee('aj-tone-red', false)
            ->assertSee('aj-tone-orange', false)
            ->assertSee('aj-tone-blue', false)
            ->assertSee('aj-soc-ico', false);

        $this->postJson('/api/appreciations', [
            'num' => $num,
            'visitor' => 'visitor-test-01',
        ])->assertOk()->assertJson([
            'ok' => true,
            'num' => $num,
            'liked' => true,
            'count' => 1,
        ]);

        $this->getJson('/api/appreciations')
            ->assertOk()
            ->assertJsonPath('rooms.'.$num, 1);

        $this->postJson('/api/appreciations', [
            'num' => $num,
            'visitor' => 'visitor-test-01',
        ])->assertOk()->assertJson([
            'liked' => false,
            'count' => 0,
        ]);

        $this->assertSame($before, $this->reservationsHash());
    }

    public function test_public_site_lists_generated_visitor_message_cards(): void
    {
        $this->get('/services')
            ->assertOk()
            ->assertSee('Messages des visiteurs', false)
            ->assertSee('id="ajGuestVoice"', false);
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Messages des visiteurs', false);

        $this->getJson('/api/appreciations')
            ->assertOk()
            ->assertJsonFragment(['channel' => 'whatsapp', 'lang' => 'fr'])
            ->assertJsonFragment(['channel' => 'instagram', 'lang' => 'ary'])
            ->assertJsonFragment(['channel' => 'sms', 'lang' => 'en'])
            ->assertJsonFragment(['channel' => 'whatsapp', 'lang' => 'es']);
    }

    public function test_admin_can_read_the_appreciation_ranking(): void
    {
        $rooms = HotelState::publicRooms();
        $num = (string) $rooms[0]['num'];
        $this->postJson('/api/appreciations', [
            'num' => $num,
            'visitor' => 'visitor-admin-01',
        ])->assertOk();

        $this->getJson('/admin/api/appreciations')->assertForbidden();

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'Direction'])
            ->getJson('/admin/api/appreciations')
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    public function test_appreciations_live_in_habillage_instead_of_the_dashboard(): void
    {
        $this->withSession(['space_admin' => true, 'space_admin_login' => 'Direction'])
            ->get('/admin')
            ->assertOk()
            ->assertSee('id="hbAppreciate"', false)
            ->assertSee('data-hb-part="avis"', false)
            ->assertSee('5. Appréciations', false)
            ->assertSee('hb-app-card', false)
            ->assertDontSee('id="dashAppreciate"', false)
            ->assertDontSee('dash-appreciate', false);
    }
}
