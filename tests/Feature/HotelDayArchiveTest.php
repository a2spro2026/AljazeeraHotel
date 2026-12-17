<?php

namespace Tests\Feature;

use App\Support\HotelReservations;
use Tests\TestCase;

class HotelDayArchiveTest extends TestCase
{
    private function reservationsHash(): string
    {
        $path = HotelReservations::path();

        return is_file($path) ? (string) md5_file($path) : '';
    }

    public function test_fiche_archive_requires_admin_session(): void
    {
        $before = $this->reservationsHash();

        $this->getJson('/admin/api/fiche-archive')->assertForbidden();

        $this->assertSame($before, $this->reservationsHash());
    }

    public function test_fiche_archive_refuses_non_developer(): void
    {
        config(['admin_spaces.developer_login' => 'zerragui']);
        $before = $this->reservationsHash();

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'chef'])
            ->getJson('/admin/api/fiche-archive')
            ->assertForbidden();

        $this->assertSame($before, $this->reservationsHash());
    }

    public function test_fiche_archive_returns_server_journal_for_developer(): void
    {
        config(['admin_spaces.developer_login' => 'zerragui']);
        $before = $this->reservationsHash();

        $this->withSession(['space_admin' => true, 'space_admin_login' => 'zerragui'])
            ->getJson('/admin/api/fiche-archive')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('source', 'server')
            ->assertJsonStructure(['events', 'occupees', 'balance_sejours', 'counts', 'generated_at']);

        $occupees = $this->withSession(['space_admin' => true, 'space_admin_login' => 'zerragui'])
            ->getJson('/admin/api/fiche-archive')
            ->json('occupees');
        if (is_array($occupees) && $occupees !== []) {
            $this->assertArrayHasKey('responsable', $occupees[0]);
            $this->assertArrayHasKey('origine', $occupees[0]);
        }

        $this->assertSame($before, $this->reservationsHash());
    }
}
