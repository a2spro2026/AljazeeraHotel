<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;

class HotelMailConfig
{
    public static function path(): string
    {
        return storage_path('app/hotel_mail.json');
    }

    /** @return array<string, mixed> */
    public static function load(): array
    {
        $path = self::path();
        if (! File::exists($path)) {
            return [];
        }

        $data = json_decode(File::get($path), true);

        return is_array($data) ? $data : [];
    }

    /** @return array<string, mixed> */
    public static function publicSettings(): array
    {
        $row = self::load();

        return [
            'enabled' => (bool) ($row['enabled'] ?? false),
            'host' => (string) ($row['host'] ?? ''),
            'port' => (int) ($row['port'] ?? 587),
            'encryption' => (string) ($row['encryption'] ?? 'tls'),
            'username' => (string) ($row['username'] ?? ''),
            'password_set' => filled($row['password'] ?? null),
            'from_address' => (string) ($row['from_address'] ?? ''),
            'from_name' => (string) ($row['from_name'] ?? 'Al Jazeera Hotel'),
        ];
    }

    /** @param  array<string, mixed>  $data */
    public static function save(array $data): void
    {
        $current = self::load();
        $password = trim((string) ($data['password'] ?? ''));
        $encrypted = $current['password'] ?? null;
        if ($password !== '') {
            $encrypted = Crypt::encryptString($password);
        }

        $payload = [
            'enabled' => (bool) ($data['enabled'] ?? false),
            'host' => trim((string) ($data['host'] ?? '')),
            'port' => (int) ($data['port'] ?? 587),
            'encryption' => (string) ($data['encryption'] ?? 'tls'),
            'username' => trim((string) ($data['username'] ?? '')),
            'password' => $encrypted,
            'from_address' => trim((string) ($data['from_address'] ?? '')),
            'from_name' => trim((string) ($data['from_name'] ?? 'Al Jazeera Hotel')),
            'updated_at' => now()->toIso8601String(),
        ];

        File::put(self::path(), json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        self::apply();
    }

    public static function apply(): void
    {
        $row = self::load();
        if (empty($row['enabled']) || blank($row['host'] ?? null) || blank($row['from_address'] ?? null)) {
            return;
        }

        $password = '';
        if (filled($row['password'] ?? null)) {
            try {
                $password = Crypt::decryptString((string) $row['password']);
            } catch (\Throwable) {
                $password = '';
            }
        }

        $encryption = (string) ($row['encryption'] ?? 'tls');
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.host' => (string) $row['host'],
            'mail.mailers.smtp.port' => (int) ($row['port'] ?? 587),
            'mail.mailers.smtp.username' => (string) ($row['username'] ?? ''),
            'mail.mailers.smtp.password' => $password,
            'mail.mailers.smtp.scheme' => $encryption === 'ssl' ? 'smtps' : null,
            'mail.from.address' => (string) $row['from_address'],
            'mail.from.name' => (string) ($row['from_name'] ?? 'Al Jazeera Hotel'),
        ]);

        Mail::purge('smtp');
    }

    public static function ready(): bool
    {
        $row = self::publicSettings();

        return $row['enabled'] && $row['host'] !== '' && $row['from_address'] !== '' && $row['password_set'];
    }
}
