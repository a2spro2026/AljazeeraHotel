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

    private static function rowStamp(array $row): int
    {
        $candidates = [
            (int) ($row['at'] ?? 0),
            (int) ($row['closedAt'] ?? 0),
            (int) ($row['cancelledAt'] ?? 0),
            (int) ($row['updatedAt'] ?? 0),
            (int) ($row['resilAt'] ?? 0),
        ];

        return max($candidates);
    }

    private static function isClosedRow(array $row): bool
    {
        return ! empty($row['closed'])
            || (($row['statusChambre'] ?? '') === 'terminee')
            || (($row['statut'] ?? '') === 'terminee');
    }

    private static function isCancelledRow(array $row): bool
    {
        return ! empty($row['cancelled'])
            || (($row['statusChambre'] ?? '') === 'annulee')
            || (($row['statut'] ?? '') === 'annulee');
    }

    /**
     * Fusionne 2 versions d'une même fiche : ne laisse jamais un champ vide
     * écraser une valeur déjà saisie, sauf wipe volontaire (fausse résa).
     */
    private static function pickRicherRow(array $a, array $b): array
    {
        $sa = self::rowStamp($a);
        $sb = self::rowStamp($b);
        $newer = $sb >= $sa ? $b : $a;
        $older = $sb >= $sa ? $a : $b;

        $merged = array_merge($older, $newer);

        foreach ($older as $k => $v) {
            if (! array_key_exists($k, $newer)) {
                continue;
            }
            $nv = $newer[$k];
            if (($nv === null || $nv === '') && $v !== null && $v !== '') {
                $merged[$k] = $v;
            }
        }

        $wipe = (($newer['resilMode'] ?? '') === 'fausse')
            || (self::isCancelledRow($newer) && (float) ($newer['montant'] ?? 1) === 0.0 && (float) ($newer['paye'] ?? 1) === 0.0);

        if ($wipe) {
            foreach (['montant', 'paye', 'solde', 'tarif', 'mnt', 'sous', 'ht', 'ttc', 'total', 'type', 'nreg', 'bnq', 'tire', 'encaisse'] as $fk) {
                if (array_key_exists($fk, $newer)) {
                    $merged[$fk] = $newer[$fk];
                }
            }
            $merged['cancelled'] = true;
            $merged['statusChambre'] = 'annulee';
            $merged['statut'] = 'annulee';
            if (! empty($newer['resilMode'])) {
                $merged['resilMode'] = $newer['resilMode'];
            }
        } else {
            if (self::isCancelledRow($a) || self::isCancelledRow($b)) {
                $src = self::isCancelledRow($newer) ? $newer : $older;
                $merged['cancelled'] = true;
                $merged['statusChambre'] = $src['statusChambre'] ?? 'annulee';
                $merged['statut'] = $src['statut'] ?? 'annulee';
                if (! empty($src['cancelledAt'])) {
                    $merged['cancelledAt'] = $src['cancelledAt'];
                }
            } elseif (self::isClosedRow($a) || self::isClosedRow($b)) {
                $src = self::isClosedRow($newer) ? $newer : (self::isClosedRow($older) ? $older : $newer);
                $merged['closed'] = true;
                $merged['statusChambre'] = $src['statusChambre'] ?? 'terminee';
                $merged['statut'] = $src['statut'] ?? 'terminee';
                if (! empty($src['closedAt'])) {
                    $merged['closedAt'] = $src['closedAt'];
                }
                if (! empty($src['depart'])) {
                    $merged['depart'] = $src['depart'];
                }
            }
        }

        return $merged;
    }

    private static function mergeLogs(array $existing, array $incoming): array
    {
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
            $byKey[$k] = isset($byKey[$k]) ? self::pickRicherRow($byKey[$k], $row) : $row;
        }

        // 2e passe anti-doublon métier : même date + même chambre + même client (non annulé)
        $byStay = [];
        foreach ($byKey as $row) {
            if (self::isCancelledRow($row)) {
                $byStay['c:'.self::logKey($row)] = $row;
                continue;
            }
            $date = substr((string) ($row['date'] ?? ''), 0, 10);
            $num = trim((string) ($row['num'] ?? ''));
            $nom = mb_strtolower(trim((string) ($row['nom'] ?? '')));
            if ($date !== '' && $num !== '' && $nom !== '') {
                $sk = "s:{$date}|{$num}|{$nom}";
                if (isset($byStay[$sk])) {
                    $byStay[$sk] = self::pickRicherRow($byStay[$sk], $row);
                    continue;
                }
                $byStay[$sk] = $row;
            } else {
                $byStay['o:'.self::logKey($row)] = $row;
            }
        }

        return array_values($byStay);
    }

    private static function findLogForResa(array $resa, string $num, array $log): ?array
    {
        $uid = (string) ($resa['uid'] ?? '');
        $at = (string) ($resa['at'] ?? '');
        $nom = mb_strtolower(trim((string) ($resa['nom'] ?? '')));
        $date = substr((string) ($resa['date'] ?? ''), 0, 10);

        foreach (array_reverse($log) as $row) {
            if (! is_array($row)) {
                continue;
            }
            if ($uid !== '' && ! empty($row['uid']) && (string) $row['uid'] === $uid) {
                return $row;
            }
            if ($at !== '' && ! empty($row['at']) && (string) $row['at'] === $at) {
                return $row;
            }
            if ((string) ($row['num'] ?? '') === $num
                && $date !== ''
                && substr((string) ($row['date'] ?? ''), 0, 10) === $date
                && $nom !== ''
                && mb_strtolower(trim((string) ($row['nom'] ?? ''))) === $nom) {
                return $row;
            }
        }

        return null;
    }

    private static function resaStillActive(array $resa, string $num, array $mergedLog): bool
    {
        $hit = self::findLogForResa($resa, $num, $mergedLog);
        if ($hit === null) {
            // Pas de trace log : conserver (sécurité anti-perte)
            return ! empty($resa['validated']);
        }
        if (self::isCancelledRow($hit) || self::isClosedRow($hit)) {
            return false;
        }

        return true;
    }

    /**
     * Fusion des occupations courantes : un PC obsolète ne peut plus
     * supprimer les chambres actives saisies ailleurs.
     */
    private static function mergeResas(array $existing, array $incoming, array $mergedLog): array
    {
        $keys = array_unique(array_merge(array_keys($existing), array_keys($incoming)));
        $out = [];
        foreach ($keys as $num) {
            $ex = $existing[$num] ?? null;
            $in = $incoming[$num] ?? null;
            if (is_array($ex) && is_array($in)) {
                $picked = self::pickRicherRow($ex, $in);
                if (self::resaStillActive($picked, (string) $num, $mergedLog)) {
                    $out[$num] = $picked;
                }
                continue;
            }
            if (is_array($in)) {
                if (self::resaStillActive($in, (string) $num, $mergedLog)) {
                    $out[$num] = $in;
                }
                continue;
            }
            if (is_array($ex)) {
                // Présente seulement côté serveur : garder si toujours active
                if (self::resaStillActive($ex, (string) $num, $mergedLog)) {
                    $out[$num] = $ex;
                }
            }
        }

        return self::cleanResas($out);
    }

    private static function mergeStatuses(array $existing, array $incoming, array $mergedResas): array
    {
        $keys = array_unique(array_merge(array_keys($existing), array_keys($incoming), array_keys($mergedResas)));
        $out = [];
        foreach ($keys as $num) {
            // Vérité métier : occupation = présence d'une résa active uniquement
            if (isset($mergedResas[$num]) && is_array($mergedResas[$num])) {
                $st = (string) ($mergedResas[$num]['statusChambre'] ?? 'occupee');
                $out[$num] = in_array($st, ['occupee', 'reservee'], true) ? $st : 'occupee';
                continue;
            }
            $in = $incoming[$num] ?? null;
            $ex = $existing[$num] ?? null;
            // Sans résa active : occupee/reservee = fantôme → disponible
            // (on conserve nettoyage / maintenance si explicitement posés)
            $candidate = ($in !== null && $in !== '') ? $in : $ex;
            if (in_array((string) $candidate, ['occupee', 'reservee'], true)) {
                $out[$num] = 'disponible';
                continue;
            }
            if ($candidate !== null && $candidate !== '') {
                $out[$num] = $candidate;
            } else {
                $out[$num] = 'disponible';
            }
        }

        return self::cleanMap($out);
    }

    /** Aligne les statuts sur les réservations actives (anti 13 occupées pour 6 résas). */
    public static function realignStatuses(array $resas, array $statuses): array
    {
        $out = self::cleanMap($statuses);
        foreach ($out as $num => $st) {
            if (! in_array((string) $st, ['occupee', 'reservee'], true)) {
                continue;
            }
            if (! isset($resas[$num]) || ! is_array($resas[$num])) {
                $out[$num] = 'disponible';
            }
        }
        foreach ($resas as $num => $resa) {
            if (! is_array($resa)) {
                continue;
            }
            $st = (string) ($resa['statusChambre'] ?? 'occupee');
            $out[(string) $num] = in_array($st, ['occupee', 'reservee'], true) ? $st : 'occupee';
        }

        return self::cleanMap($out);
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

        $data = json_decode(DeveloperMask::scrubJson(File::get($path)), true) ?: [];
        $resas = self::cleanResas($data['resas'] ?? []);
        $statuses = self::realignStatuses($resas, self::cleanMap($data['statuses'] ?? []));
        $rawLog = is_array($data['log'] ?? null) ? array_values($data['log']) : [];
        $dedupLog = self::mergeLogs([], $rawLog);

        return [
            'resas' => $resas === [] ? new \stdClass : (object) $resas,
            'log' => $dedupLog,
            'statuses' => $statuses === [] ? new \stdClass : (object) $statuses,
            'updated_at' => $data['updated_at'] ?? null,
        ];
    }

    /** Payload navigateur : retire les pièces jointes base64 (sinon localStorage saturation → KPI vides). */
    public static function slimForClient(array $payload): array
    {
        $log = [];
        foreach (is_array($payload['log'] ?? null) ? $payload['log'] : [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            if (isset($row['idDoc']) && is_string($row['idDoc']) && strlen($row['idDoc']) > 400) {
                $row['idDoc'] = '';
                $row['idDocStored'] = true;
            }
            $log[] = $row;
        }
        $payload['log'] = $log;

        return $payload;
    }

    public static function loadForClient(): array
    {
        return self::slimForClient(self::load());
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
                ? (json_decode(DeveloperMask::scrubJson(File::get(self::path())), true) ?: [])
                : [];
            $payload = DeveloperMask::scrub($payload);

            self::snapshotCurrent();

            $incomingResas = self::cleanResas($payload['resas'] ?? []);
            $incomingStatuses = self::cleanMap($payload['statuses'] ?? []);
            $incomingLog = is_array($payload['log'] ?? null) ? array_values($payload['log']) : [];
            $existingLog = is_array($existing['log'] ?? null) ? array_values($existing['log']) : [];
            $existingResas = self::cleanResas($existing['resas'] ?? []);
            $existingStatuses = self::cleanMap($existing['statuses'] ?? []);

            // Garde critique : un payload vide ne doit jamais écraser un fichier métier existant
            $incomingEmpty = $incomingResas === [] && $incomingLog === [];
            $existingRich = $existingResas !== [] || $existingLog !== [];
            if ($incomingEmpty && $existingRich) {
                return self::load();
            }

            // 1) Historique : union protégée (aucune fiche perdue)
            $mergedLog = self::mergeLogs($existingLog, $incomingLog);

            // 2) Occupations : fusion anti-écrasement multi-PC
            $mergedResas = self::mergeResas($existingResas, $incomingResas, $mergedLog);

            // 3) Statuts alignés sur les occupations fusionnées
            $mergedStatuses = self::realignStatuses(
                $mergedResas,
                self::mergeStatuses($existingStatuses, $incomingStatuses, $mergedResas)
            );

            $data = [
                'resas' => $mergedResas === [] ? new \stdClass : (object) $mergedResas,
                'log' => $mergedLog,
                'statuses' => $mergedStatuses === [] ? new \stdClass : (object) $mergedStatuses,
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
