<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class HotelAdminMessages
{
    public static function path(): string
    {
        return storage_path('app/hotel_admin_messages.json');
    }

    public static function load(): array
    {
        $path = self::path();
        if (! File::exists($path)) {
            return ['items' => []];
        }

        $data = json_decode(File::get($path), true) ?: [];

        return [
            'items' => is_array($data['items'] ?? null) ? array_values($data['items']) : [],
            'updated_at' => $data['updated_at'] ?? null,
        ];
    }

    public static function listFor(string $login): array
    {
        $login = mb_strtolower(trim($login));
        $items = [];
        foreach (self::load()['items'] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $applied = is_array($row['applied_by'] ?? null) ? $row['applied_by'] : [];
            $appliedKeys = array_map(fn ($k) => mb_strtolower((string) $k), array_keys($applied));
            $items[] = [
                'id' => (string) ($row['id'] ?? ''),
                'text' => (string) ($row['text'] ?? ''),
                'from' => DeveloperMask::name($row['from'] ?? ''),
                'at' => (string) ($row['at'] ?? ''),
                'applied' => $login !== '' && in_array($login, $appliedKeys, true),
            ];
        }

        return array_reverse($items);
    }

    public static function unreadCount(string $login): int
    {
        return count(array_filter(self::listFor($login), fn ($row) => empty($row['applied'])));
    }

    public static function add(string $text, string $from): array
    {
        return self::mutate(function (array $items) use ($text, $from) {
            $item = [
                'id' => (string) Str::uuid(),
                'text' => $text,
                'from' => DeveloperMask::name($from),
                'at' => now()->toIso8601String(),
                'applied_by' => [],
            ];
            $items[] = $item;

            return [$items, $item];
        });
    }

    public static function apply(string $id, string $login): ?array
    {
        $login = trim($login);
        if ($id === '' || $login === '') {
            return null;
        }

        return self::mutate(function (array $items) use ($id, $login) {
            $found = null;
            foreach ($items as &$row) {
                if (! is_array($row) || (string) ($row['id'] ?? '') !== $id) {
                    continue;
                }
                $applied = is_array($row['applied_by'] ?? null) ? $row['applied_by'] : [];
                $applied[$login] = now()->toIso8601String();
                $row['applied_by'] = $applied;
                $found = $row;
                break;
            }
            unset($row);

            return [$items, $found];
        });
    }

    private static function mutate(callable $callback): mixed
    {
        File::ensureDirectoryExists(dirname(self::path()));
        $lock = @fopen(self::path().'.lock', 'c');
        if ($lock) {
            @flock($lock, LOCK_EX);
        }

        try {
            $items = self::load()['items'];
            [$items, $result] = $callback($items);
            $payload = [
                'items' => array_values($items),
                'updated_at' => now()->toIso8601String(),
            ];
            $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            if ($json !== false) {
                self::atomicWrite(self::path(), $json);
            }

            return $result;
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        }
    }

    private static function atomicWrite(string $path, string $json): void
    {
        File::ensureDirectoryExists(dirname($path));
        $tmp = $path.'.tmp.'.getmypid().'.'.bin2hex(random_bytes(4));
        File::put($tmp, $json);
        if (! @rename($tmp, $path)) {
            File::put($path, $json);
            @unlink($tmp);
        }
    }
}
