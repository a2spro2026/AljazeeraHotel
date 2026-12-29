<?php

namespace Tests\Feature;

use App\Support\HotelMailConfig;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class HotelMailConfigTest extends TestCase
{
    protected function tearDown(): void
    {
        if (File::exists(HotelMailConfig::path())) {
            File::delete(HotelMailConfig::path());
        }
        parent::tearDown();
    }

    public function test_reception_cannot_read_mail_configuration(): void
    {
        $this->withSession([
            'space_admin' => true,
            'space_admin_login' => 'recep.mail',
            'space_admin_profil' => 'Réception',
            'space_admin_auth' => ['cfg-hotel' => ['voir' => true]],
        ])->getJson('/admin/api/mail-config')->assertForbidden();
    }

    public function test_direction_can_save_mail_configuration_without_exposing_password(): void
    {
        $session = [
            'space_admin' => true,
            'space_admin_login' => 'chef',
            'space_admin_profil' => 'Direction',
            'space_admin_auth' => null,
        ];

        $this->withSession($session)->postJson('/admin/api/mail-config', [
            'enabled' => true,
            'host' => 'smtp.hotel.test',
            'port' => 587,
            'encryption' => 'tls',
            'username' => 'envoi@hotel.test',
            'password' => 'SecretMail1',
            'from_address' => 'hotel@hotel.test',
            'from_name' => 'Al Jazeera Hotel',
        ])->assertOk()
            ->assertJsonPath('mail.host', 'smtp.hotel.test')
            ->assertJsonPath('mail.password_set', true)
            ->assertJsonMissingPath('mail.password');

        $this->withSession($session)->getJson('/admin/api/mail-config')
            ->assertOk()
            ->assertJsonPath('mail.from_address', 'hotel@hotel.test')
            ->assertJsonMissingPath('mail.password');

        HotelMailConfig::apply();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.hotel.test', config('mail.mailers.smtp.host'));
        $this->assertSame('hotel@hotel.test', config('mail.from.address'));
    }
}
