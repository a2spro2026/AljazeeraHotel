<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

class HotelState
{
    public const ALLOWED_KEYS = [
        'aj_ch_catalog',
        'aj_ch_floors',
        'aj_cfg_carousel',
        'aj_cfg_hotel',
        'aj_ch_contenu',
        'aj_origines',
        'aj_bc_meta',
        'aj_bp_meta',
        'aj_frns',
        'aj_bons',
        'aj_regls',
        'aj_stock_mv',
        'aj_stock_etat',
        'aj_pers',
        'aj_ch_hist',
        'aj_ch_status_log',
    ];

    public const PUBLIC_KEYS = [
        'aj_ch_catalog',
        'aj_ch_floors',
        'aj_cfg_carousel',
    ];

    public static function path(): string
    {
        return storage_path('app/hotel_state.json');
    }

    public static function backupDir(): string
    {
        return storage_path('app/backups');
    }

    private static function snapshotCurrent(): void
    {
        $path = self::path();
        if (! File::exists($path)) {
            return;
        }
        $dir = self::backupDir();
        File::ensureDirectoryExists($dir);
        $stamp = now()->format('Y-m-d_H-i-s');
        $dest = $dir.DIRECTORY_SEPARATOR."hotel_state_{$stamp}.json";
        if (! File::exists($dest)) {
            File::copy($path, $dest);
        }
        $files = glob($dir.DIRECTORY_SEPARATOR.'hotel_state_*.json') ?: [];
        rsort($files);
        foreach (array_slice($files, 50) as $old) {
            @unlink($old);
        }
    }

    public static function load(): array
    {
        $path = self::path();
        if (! File::exists($path)) {
            return [
                'keys' => new \stdClass,
                'timestamps' => new \stdClass,
                'updated_at' => null,
            ];
        }

        $data = json_decode(File::get($path), true) ?: [];
        $rawKeys = is_array($data['keys'] ?? null) ? $data['keys'] : [];
        $rawTs = is_array($data['timestamps'] ?? null) ? $data['timestamps'] : [];

        $keys = [];
        foreach (self::ALLOWED_KEYS as $k) {
            if (array_key_exists($k, $rawKeys) && $rawKeys[$k] !== null) {
                $keys[$k] = $rawKeys[$k];
            }
        }

        $timestamps = [];
        foreach ($keys as $k => $_) {
            if (isset($rawTs[$k])) {
                $timestamps[$k] = (int) $rawTs[$k];
            }
        }

        return [
            'keys' => $keys === [] ? new \stdClass : (object) $keys,
            'timestamps' => $timestamps === [] ? new \stdClass : (object) $timestamps,
            'updated_at' => $data['updated_at'] ?? null,
        ];
    }

    public static function publicCatalog(): array
    {
        $loaded = self::load();
        $keys = (array) $loaded['keys'];
        $out = [];
        foreach (self::PUBLIC_KEYS as $k) {
            if (array_key_exists($k, $keys)) {
                $out[$k] = $keys[$k];
            }
        }

        return $out;
    }

    public static function savePatch(array $patch): array
    {
        $existing = File::exists(self::path())
            ? (json_decode(File::get(self::path()), true) ?: [])
            : [];

        $keys = is_array($existing['keys'] ?? null) ? $existing['keys'] : [];
        $timestamps = is_array($existing['timestamps'] ?? null) ? $existing['timestamps'] : [];

        $changed = false;
        $nowMs = (int) round(microtime(true) * 1000);

        foreach (self::ALLOWED_KEYS as $k) {
            if (! array_key_exists($k, $patch)) {
                continue;
            }
            $val = $patch[$k];
            if ($val === null) {
                continue;
            }
            $keys[$k] = $val;
            $timestamps[$k] = $nowMs;
            $changed = true;
        }

        if ($changed) {
            self::snapshotCurrent();
            $data = [
                'keys' => $keys === [] ? new \stdClass : (object) $keys,
                'timestamps' => $timestamps === [] ? new \stdClass : (object) $timestamps,
                'updated_at' => now()->toIso8601String(),
            ];
            File::ensureDirectoryExists(dirname(self::path()));
            File::put(self::path(), json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        }

        return self::load();
    }
}
