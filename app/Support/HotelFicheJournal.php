<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

class HotelFicheJournal
{
    public static function path(): string
    {
        return storage_path('app/hotel_fiche_archive.json');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, stored: int}
     */
    public static function capture(array $payload, string $login, bool $confirmed): array
    {
        $rows = DeveloperMask::scrub(self::rowsFromPayload($payload));
        $login = DeveloperMask::name($login);
        if ($rows === []) {
            return ['ok' => true, 'stored' => 0];
        }

        return self::withLock(function (array $store) use ($rows, $login, $confirmed) {
            $known = [];
            foreach ($store['entries'] as $entry) {
                if (is_array($entry) && ! empty($entry['fingerprint'])) {
                    $known[(string) $entry['fingerprint']] = true;
                }
            }

            $stored = 0;
            $now = now()->toIso8601String();
            foreach ($rows as $row) {
                $fingerprint = self::fingerprint($row, $confirmed);
                if (isset($known[$fingerprint])) {
                    continue;
                }
                $store['entries'][] = [
                    'fingerprint' => $fingerprint,
                    'captured_at' => $now,
                    'login' => $login,
                    'confirmed' => $confirmed,
                    'row' => $row,
                ];
                $known[$fingerprint] = true;
                $stored++;
            }

            if (count($store['entries']) > 8000) {
                $store['entries'] = array_values(array_slice($store['entries'], -8000));
            }

            if ($confirmed) {
                $store['entries'] = self::markConfirmed($store['entries'], $rows);
            }

            self::write($store);

            return ['ok' => true, 'stored' => $stored];
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function entries(): array
    {
        $store = self::read();

        return array_values(array_filter($store['entries'], 'is_array'));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    public static function rowsFromPayload(array $payload): array
    {
        $rows = [];
        $resas = $payload['resas'] ?? [];
        if (is_object($resas)) {
            $resas = (array) $resas;
        }
        if (is_array($resas)) {
            foreach ($resas as $num => $resa) {
                if (! is_array($resa)) {
                    continue;
                }
                $resa['num'] = (string) ($resa['num'] ?? $num);
                if (self::worthKeeping($resa)) {
                    $rows[] = self::present($resa);
                }
            }
        }

        $log = $payload['log'] ?? [];
        if (is_array($log)) {
            foreach ($log as $row) {
                if (is_array($row) && self::worthKeeping($row)) {
                    $rows[] = self::present($row);
                }
            }
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public static function identity(array $row): string
    {
        $uid = trim((string) ($row['uid'] ?? ''));
        if ($uid !== '') {
            return 'uid:'.$uid;
        }
        $ref = trim((string) ($row['ref'] ?? ($row['id'] ?? '')));
        $num = trim((string) ($row['num'] ?? ''));
        $nom = mb_strtolower(trim((string) ($row['nom'] ?? '')));

        return 'k:'.$ref.'|'.$num.'|'.$nom;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function present(array $row): array
    {
        return [
            'uid' => (string) ($row['uid'] ?? ''),
            'ref' => (string) ($row['ref'] ?? ($row['id'] ?? '')),
            'ref_manuelle' => (string) ($row['refManuelle'] ?? ($row['ref_manuelle'] ?? '')),
            'code_prest' => (string) ($row['codePrest'] ?? ($row['code_prest'] ?? '')),
            'num' => (string) ($row['num'] ?? ''),
            'nom' => (string) ($row['nom'] ?? ''),
            'responsable' => (string) ($row['commercial'] ?? ($row['responsable'] ?? '')),
            'origine' => (string) ($row['canal'] ?? ($row['origine'] ?? '')),
            'origine_nom' => (string) ($row['commercialNom'] ?? ($row['origine_nom'] ?? '')),
            'date' => (string) ($row['date'] ?? ''),
            'depart' => (string) ($row['depart'] ?? ''),
            'status' => (string) ($row['statusChambre'] ?? ($row['statut'] ?? ($row['status'] ?? ''))),
            'montant' => $row['montant'] ?? ($row['ttc'] ?? ''),
            'paye' => $row['paye'] ?? ($row['mnt'] ?? ''),
            'solde' => $row['solde'] ?? '',
            'at' => $row['at'] ?? null,
            'updatedAt' => $row['updatedAt'] ?? null,
            'closedAt' => $row['closedAt'] ?? null,
            'validated' => ! empty($row['validated']),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function worthKeeping(array $row): bool
    {
        $nom = trim((string) ($row['nom'] ?? ''));
        $num = trim((string) ($row['num'] ?? ''));

        return $nom !== '' || ($num !== '' && ! empty($row['validated']));
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function fingerprint(array $row, bool $confirmed): string
    {
        return sha1(implode('|', [
            self::identity($row),
            (string) ($row['status'] ?? ''),
            (string) ($row['montant'] ?? ''),
            (string) ($row['paye'] ?? ''),
            (string) ($row['date'] ?? ''),
            (string) ($row['depart'] ?? ''),
            (string) ($row['updatedAt'] ?? ($row['at'] ?? '')),
            $confirmed ? '1' : '0',
        ]));
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private static function markConfirmed(array $entries, array $rows): array
    {
        $ids = [];
        foreach ($rows as $row) {
            $ids[self::identity($row)] = true;
        }
        foreach ($entries as $i => $entry) {
            $row = is_array($entry['row'] ?? null) ? $entry['row'] : [];
            if (isset($ids[self::identity($row)])) {
                $entries[$i]['confirmed'] = true;
            }
        }

        return $entries;
    }

    /**
     * @return array{entries: list<array<string, mixed>>, updated_at: string|null}
     */
    private static function read(): array
    {
        $path = self::path();
        if (! File::exists($path)) {
            return ['entries' => [], 'updated_at' => null];
        }
        $data = json_decode(DeveloperMask::scrubJson(File::get($path)), true);
        foreach (is_array($data['entries'] ?? null) ? $data['entries'] : [] as $i => $entry) {
            if (is_array($entry) && DeveloperMask::isDeveloper($entry['login'] ?? null)) {
                $data['entries'][$i]['login'] = DeveloperMask::ALIAS;
            }
        }

        return [
            'entries' => is_array($data['entries'] ?? null) ? array_values($data['entries']) : [],
            'updated_at' => $data['updated_at'] ?? null,
        ];
    }

    /**
     * @param  array{entries: list<array<string, mixed>>}  $store
     */
    private static function write(array $store): void
    {
        $payload = [
            'entries' => array_values($store['entries'] ?? []),
            'updated_at' => now()->toIso8601String(),
        ];
        File::ensureDirectoryExists(dirname(self::path()));
        $tmp = self::path().'.tmp.'.getmypid();
        File::put($tmp, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        if (! @rename($tmp, self::path())) {
            File::put(self::path(), json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            @unlink($tmp);
        }
    }

    private static function withLock(callable $callback): mixed
    {
        File::ensureDirectoryExists(dirname(self::path()));
        $lock = @fopen(self::path().'.lock', 'c');
        if ($lock) {
            @flock($lock, LOCK_EX);
        }

        try {
            return $callback(self::read());
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        }
    }
}
