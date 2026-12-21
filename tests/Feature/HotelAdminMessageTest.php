<?php

namespace Tests\Feature;

use App\Support\HotelAdminMessages;
use App\Support\HotelReservations;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class HotelAdminMessageTest extends TestCase
{
    private function reservationsHash(): string
    {
        $path = HotelReservations::path();

        return is_file($path) ? (string) md5_file($path) : '';
    }

    protected function tearDown(): void
    {
        $path = HotelAdminMessages::path();
        if (File::exists($path)) {
            File::delete($path);
        }
        if (File::exists($path.'.lock')) {
            File::delete($path.'.lock');
        }
        parent::tearDown();
    }

    public function test_staff_cannot_send_admin_message(): void
    {
        config(['admin_spaces.developer_login' => 'zerragui']);
        $before = $this->reservationsHash();

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'chef'])
            ->postJson('/admin/api/admin-messages', ['text' => 'Message staff interdit'])
            ->assertForbidden();

        $this->assertSame($before, $this->reservationsHash());
        $this->assertFileDoesNotExist(HotelAdminMessages::path());
    }

    public function test_developer_can_send_and_staff_can_apply(): void
    {
        config(['admin_spaces.developer_login' => 'zerragui']);
        $before = $this->reservationsHash();

        $created = $this->withSession(['space_admin' => true, 'space_admin_login' => 'zerragui'])
            ->postJson('/admin/api/admin-messages', [
                'text' => 'Avertir le staff : fermeture de session et reconnexion après 2 heures.',
            ])
            ->assertOk()
            ->json('item');

        $staff = [
            'space_admin' => true,
            'space_admin_login' => 'chef',
            'space_admin_profil' => 'Réception',
            'space_admin_auth' => [
                'dashboard' => ['voir' => true],
                'bell-msg' => ['voir' => true],
            ],
        ];

        $this->withSession($staff)
            ->getJson('/admin/api/admin-messages')
            ->assertOk()
            ->assertJsonPath('unread', 1);

        $this->withSession($staff)
            ->postJson('/admin/api/admin-messages/'.$created['id'].'/apply')
            ->assertOk()
            ->assertJsonPath('unread', 0);

        $this->assertSame($before, $this->reservationsHash());
    }
}
