<?php

namespace App\Support;

class HotelDayArchive
{
    public static function build(?int $nowMs = null): array
    {
        $nowMs ??= (int) floor(microtime(true) * 1000);
        $fromMs = $nowMs - (24 * 60 * 60 * 1000);
        $payload = HotelReservations::load();
        $log = is_array($payload['log'] ?? null) ? $payload['log'] : [];
        $resas = self::asMap($payload['resas'] ?? []);

        $events = [];
        $closed = [];
        foreach ($log as $row) {
            if (! is_array($row)) {
                continue;
            }
            if (self::touchedInWindow($row, $fromMs, $nowMs)) {
                $events[] = self::present($row);
            }
            if (self::closedInWindow($row, $fromMs, $nowMs)) {
                $closed[] = self::present($row);
            }
        }

        $occupied = [];
        foreach ($resas as $num => $resa) {
            if (! is_array($resa)) {
                continue;
            }
            $st = (string) ($resa['statusChambre'] ?? '');
            if (! empty($resa['validated']) && in_array($st, ['occupee', 'reservee'], true)) {
                $occupied[] = self::present($resa + ['num' => (string) $num]);
            }
        }

        return [
            'ok' => true,
            'generated_at' => now()->toIso8601String(),
            'from' => date('c', (int) floor($fromMs / 1000)),
            'to' => date('c', (int) floor($nowMs / 1000)),
            'source' => 'server',
            'events' => $events,
            'occupees' => $occupied,
            'balance_sejours' => $closed,
            'counts' => [
                'events' => count($events),
                'occupees' => count($occupied),
                'balance_sejours' => count($closed),
            ],
        ];
    }

    private static function asMap(mixed $raw): array
    {
        if (is_object($raw)) {
            $raw = (array) $raw;
        }
        if (! is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $k => $v) {
            if (is_array($v)) {
                $out[(string) $k] = $v;
            }
        }

        return $out;
    }

    private static function stampMs(mixed $value): int
    {
        $n = (int) $value;
        if ($n <= 0) {
            return 0;
        }
        if ($n < 20_000_000_000) {
            return $n * 1000;
        }

        return $n;
    }

    private static function touchedInWindow(array $row, int $fromMs, int $nowMs): bool
    {
        foreach (['at', 'updatedAt', 'closedAt', 'cancelledAt', 'lateEntryAt'] as $key) {
            $stamp = self::stampMs($row[$key] ?? 0);
            if ($stamp >= $fromMs && $stamp <= $nowMs + 60_000) {
                return true;
            }
        }

        return false;
    }

    private static function closedInWindow(array $row, int $fromMs, int $nowMs): bool
    {
        $closed = ! empty($row['closed']) || (($row['statusChambre'] ?? '') === 'terminee');
        if (! $closed) {
            return false;
        }
        $stamp = self::stampMs($row['closedAt'] ?? ($row['updatedAt'] ?? ($row['at'] ?? 0)));

        return $stamp >= $fromMs && $stamp <= $nowMs + 60_000;
    }

    private static function present(array $row): array
    {
        return [
            'uid' => (string) ($row['uid'] ?? ''),
            'ref' => (string) ($row['ref'] ?? ($row['id'] ?? '')),
            'num' => (string) ($row['num'] ?? ''),
            'nom' => (string) ($row['nom'] ?? ''),
            'responsable' => (string) ($row['commercial'] ?? ''),
            'origine' => (string) ($row['canal'] ?? ''),
            'origine_nom' => (string) ($row['commercialNom'] ?? ''),
            'date' => (string) ($row['date'] ?? ''),
            'depart' => (string) ($row['depart'] ?? ''),
            'status' => (string) ($row['statusChambre'] ?? ($row['statut'] ?? '')),
            'montant' => $row['montant'] ?? ($row['ttc'] ?? ''),
            'paye' => $row['paye'] ?? ($row['mnt'] ?? ''),
            'solde' => $row['solde'] ?? '',
            'at' => $row['at'] ?? null,
            'closedAt' => $row['closedAt'] ?? null,
            'validated' => ! empty($row['validated']),
        ];
    }
}
