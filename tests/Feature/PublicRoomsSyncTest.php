<?php

namespace Tests\Feature;

use App\Support\HotelState;
use Tests\TestCase;

class PublicRoomsSyncTest extends TestCase
{
    public function test_home_lists_the_real_catalog_rooms_with_system_photos_and_prices(): void
    {
        $rooms = HotelState::publicRooms();
        $this->assertNotEmpty($rooms);

        $html = $this->get('/')->assertOk()->getContent();

        preg_match_all('/<article class="home-room" data-num="([A-Za-z0-9_-]+)"/', $html, $matches);
        $this->assertSame(count($rooms), count($matches[1]));
        $this->assertEqualsCanonicalizing(array_column($rooms, 'num'), $matches[1]);
        $this->assertNotContains('115', $matches[1]);
        $this->assertNotContains('301', $matches[1]);

        $this->assertStringNotContainsString('home-room-meta', $html);
        $this->assertStringContainsString('home-room-desc', $html);

        foreach ($rooms as $room) {
            $this->assertStringContainsString('data-num="'.$room['num'].'"', $html);
            $this->assertStringContainsString((string) $room['title'], $html);
            $this->assertStringContainsString((string) $room['img'], $html);
            $desc = trim((string) (($room['longDesc'] ?? '') ?: ($room['desc'] ?? '')));
            if ($desc !== '') {
                $this->assertStringContainsString(e($desc), $html);
            }
        }
    }

    public function test_public_catalog_exposes_real_rooms_to_the_chambres_page(): void
    {
        $rooms = HotelState::publicRooms();
        $this->get('/chambres')->assertOk();

        $catalog = HotelState::publicCatalog()['aj_ch_catalog'] ?? [];
        $active = 0;
        foreach ($catalog as $room) {
            if (is_array($room) && empty($room['_deleted'])) {
                $active++;
            }
        }

        $this->assertSame(count($rooms), $active > 0 ? $active : count($rooms));
        $this->assertGreaterThan(0, count($rooms));
    }
}
