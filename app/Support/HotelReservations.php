<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

class HotelReservations
{
    public static function path(): string
    {
        return storage_path('app/hotel_reservations.json');
    }

    public static function backupDir(): string
    {
        return storage_path('app/backups');
    }

    private static function cleanMap(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $k => $v) {
            if ($v === null || $v === '') {
                continue;
            }
            $out[(string) $k] = $v;
        }

        return $out;
    }

    private static function cleanResas(mixed $raw): array
    {
        $map = self::cleanMap($raw);
        foreach ($map as $k => $v) {
            if (is_array($v)) {
                $v['num'] = (string) $k;
                $map[$k] = $v;
            }
        }

        return $map;
    }

    private static function logKey(array $row): string
    {
        if (! empty($row['uid'])) {
            return 'uid:'.(string) $row['uid'];
        }
        $nom = mb_strtolower(trim((string) ($row['nom'] ?? '')));
        if (! empty($row['at'])) {
            return 'at:'.(string) $row['at'].'|'.$nom;
        }

        return 'k:'.($row['date'] ?? '').'|'.$nom.'|'.($row['num'] ?? '');
    }

    private static function mergeLogs(array $existing, array $incoming): array
    {
        if ($existing === []) {
            $byKey = [];
            foreach ($incoming as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $byKey[self::logKey($row)] = $row;
            }

            return array_values($byKey);
        }
        $byKey = [];
        foreach ($existing as $row) {
            if (! is_array($row)) {
                continue;
            }
            $byKey[self::logKey($row)] = $row;
        }
        foreach ($incoming as $row) {
            if (! is_array($row)) {
                continue;
            }
            $k = self::logKey($row);
            $byKey[$k] = isset($byKey[$k]) ? array_merge($byKey[$k], $row) : $row;
        }

        // 2e passe anti-doublon métier : même date + même chambre + même client (non annulé)
        $byStay = [];
        foreach ($byKey as $row) {
            if (! empty($row['cancelled'])) {
                $byStay['c:'.self::logKey($row)] = $row;
                continue;
            }
            $date = substr((string) ($row['date'] ?? ''), 0, 10);
            $num = trim((string) ($row['num'] ?? ''));
            $nom = mb_strtolower(trim((string) ($row['nom'] ?? '')));
            if ($date !== '' && $num !== '' && $nom !== '') {
                $sk = "s:{$date}|{$num}|{$nom}";
                if (isset($byStay[$sk])) {
                    $prev = $byStay[$sk];
                    $prevClosed = ! empty($prev['closed']) || (($prev['statusChambre'] ?? '') === 'terminee');
                    $rowClosed = ! empty($row['closed']) || (($row['statusChambre'] ?? '') === 'terminee');
                    $byStay[$sk] = ($prevClosed && ! $rowClosed)
                        ? array_merge($row, $prev)
                        : array_merge($prev, $row);
                    continue;
                }
                $byStay[$sk] = $row;
            } else {
                $byStay['o:'.self::logKey($row)] = $row;
            }
        }

        return array_values($byStay);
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
        $dest = $dir.DIRECTORY_SEPARATOR."hotel_reservations_{$stamp}.json";
        if (! File::exists($dest)) {
            File::copy($path, $dest);
        }
        $files = glob($dir.DIRECTORY_SEPARATOR.'hotel_reservations_*.json') ?: [];
        rsort($files);
        foreach (array_slice($files, 50) as $old) {
            @unlink($old);
        }
    }

    public static function load(): array
    {
        $path = self::path();
        if (! File::exists($path)) {
            return ['resas' => new \stdClass, 'log' => [], 'statuses' => new \stdClass];
        }

        $data = json_decode(File::get($path), true) ?: [];
        $resas = self::cleanResas($data['resas'] ?? []);
        $statuses = self::cleanMap($data['statuses'] ?? []);
        $rawLog = is_array($data['log'] ?? null) ? array_values($data['log']) : [];
        $dedupLog = self::mergeLogs([], $rawLog);

        return [
            'resas' => $resas === [] ? new \stdClass : (object) $resas,
            'log' => $dedupLog,
            'statuses' => $statuses === [] ? new \stdClass : (object) $statuses,
            'updated_at' => $data['updated_at'] ?? null,
        ];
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

    public static function save(array $payload): array
    {
        File::ensureDirectoryExists(dirname(self::path()));
        $lock = @fopen(self::path().'.lock', 'c');
        if ($lock) {
            @flock($lock, LOCK_EX);
        }

        try {
            $existing = File::exists(self::path())
                ? (json_decode(File::get(self::path()), true) ?: [])
                : [];

            self::snapshotCurrent();

            $resasArr = self::cleanResas($payload['resas'] ?? []);
            $statusesArr = self::cleanMap($payload['statuses'] ?? []);
            $incomingLog = is_array($payload['log'] ?? null) ? array_values($payload['log']) : [];
            $existingLog = is_array($existing['log'] ?? null) ? array_values($existing['log']) : [];

            // Protège l'historique : fusionne sans doublons (même en cas de renommage de chambre)
            $mergedLog = self::mergeLogs($existingLog, $incomingLog);

            $resas = $resasArr === [] ? new \stdClass : (object) $resasArr;
            $statuses = $statusesArr === [] ? new \stdClass : (object) $statusesArr;

            $data = [
                'resas' => $resas,
                'log' => $mergedLog,
                'statuses' => $statuses,
                'updated_at' => now()->toIso8601String(),
            ];

            $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            if ($json !== false) {
                self::atomicWrite(self::path(), $json);
            }

            return [
                'resas' => $data['resas'],
                'log' => $data['log'],
                'statuses' => $data['statuses'],
                'updated_at' => $data['updated_at'],
            ];
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        }
    }
}
