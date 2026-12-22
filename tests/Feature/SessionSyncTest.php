<?php

namespace Tests\Feature;

use App\Support\HotelReservations;
use Tests\TestCase;

class SessionSyncTest extends TestCase
{
    private function reservationsHash(): string
    {
        $path = HotelReservations::path();

        return is_file($path) ? (string) md5_file($path) : '';
    }

    public function test_keepalive_requires_admin_session(): void
    {
        $this->getJson('/admin/api/session-keepalive')
            ->assertForbidden();
    }

    public function test_keepalive_returns_csrf_when_session_is_valid(): void
    {
        $this->withSession(['space_admin' => true, 'space_admin_login' => 'chef'])
            ->getJson('/admin/api/session-keepalive')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['csrf', 'lifetime_minutes', 'login']);
    }

    public function test_reservations_api_refuses_expired_session(): void
    {
        $before = $this->reservationsHash();

        $this->getJson('/admin/api/reservations')->assertForbidden();
        $this->postJson('/admin/api/reservations', [
            'resas' => [],
            'log' => [],
            'statuses' => [],
        ])->assertForbidden();

        $this->assertSame($before, $this->reservationsHash());
    }

    public function test_empty_reservation_payload_does_not_wipe_existing_file(): void
    {
        $before = $this->reservationsHash();
        $loaded = HotelReservations::load();
        $hadData = (is_array($loaded['log'] ?? null) && $loaded['log'] !== [])
            || (is_object($loaded['resas'] ?? null) && (array) $loaded['resas'] !== [])
            || (is_array($loaded['resas'] ?? null) && $loaded['resas'] !== []);

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'Direction'])
            ->postJson('/admin/api/reservations', [
                'resas' => [],
                'log' => [],
                'statuses' => [],
            ])
            ->assertOk();

        if ($hadData) {
            $this->assertSame($before, $this->reservationsHash());
        }
    }

    public function test_read_only_profile_is_refused_on_write_but_session_stays_alive(): void
    {
        $before = $this->reservationsHash();
        $session = [
            'space_admin' => true,
            'space_admin_login' => 'mustapha',
            'space_admin_profil' => 'Réception',
            'space_admin_auth' => ['ch-occupees' => ['voir' => true]],
        ];

        $this->withSession($session)
            ->postJson('/admin/api/reservations', ['resas' => ['101' => ['nom' => 'X']], 'log' => [], 'statuses' => []])
            ->assertForbidden();

        $this->withSession($session)
            ->getJson('/admin/api/session-keepalive')
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertSame($before, $this->reservationsHash());
    }

    public function test_permission_refusal_does_not_lock_the_session_in_the_page(): void
    {
        $source = file_get_contents(resource_path('views/admin.blade.php'));
        $this->assertNotFalse($source);
        $this->assertStringContainsString('async function lockExpired(kind){', $source);
        $this->assertStringContainsString('notifyDenied();', $source);
        $this->assertStringContainsString('if(!canWriteResas()){', $source);
        $this->assertStringContainsString("if(!window.AJ_SESSION?.isBlocked?.())clearPending();", $source);
    }

    public function test_csrf_expired_message_no_longer_promises_automatic_reconnect(): void
    {
        $source = file_get_contents(base_path('bootstrap/app.php'));
        $this->assertNotFalse($source);
        $this->assertStringContainsString('Jeton de sécurité expiré. Vérification de la session en cours.', $source);
        $this->assertStringNotContainsString('Reconnexion automatique en cours.', $source);
    }
}
