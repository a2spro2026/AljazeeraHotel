<?php

namespace App\Support;

class HotelDayArchive
{
    /**
     * @param  array{from?: string, to?: string, month?: string, client?: string, responsable?: string}  $filters
     */
    public static function build(?int $nowMs = null, array $filters = []): array
    {
        $nowMs ??= (int) floor(microtime(true) * 1000);
        [$fromMs, $toMs, $rangeLabel] = self::range($filters, $nowMs);
        $client = mb_strtolower(trim((string) ($filters['client'] ?? '')));
        $responsable = mb_strtolower(trim((string) ($filters['responsable'] ?? '')));
        $namedSearch = $client !== '' || $responsable !== '';

        $payload = HotelReservations::load();
        $log = is_array($payload['log'] ?? null) ? $payload['log'] : [];
        $resas = self::asMap($payload['resas'] ?? []);
        $serverIds = self::serverIds($log, $resas);

        $events = [];
        $seen = [];
        foreach (HotelFicheJournal::entries() as $entry) {
            $row = is_array($entry['row'] ?? null) ? $entry['row'] : [];
            if ($row === []) {
                continue;
            }
            $presented = HotelFicheJournal::present($row);
            $id = HotelFicheJournal::identity($presented);
            $onServer = isset($serverIds[$id]);
            $confirmed = ! empty($entry['confirmed']) && $onServer;
            $presented['archive'] = $confirmed ? 'Confirmée' : 'Non confirmée serveur';
            $presented['captured_at'] = (string) ($entry['captured_at'] ?? '');
            if (! self::matches($presented, $fromMs, $toMs, $client, $responsable, $namedSearch || $rangeLabel === '24h', (string) ($entry['captured_at'] ?? ''), $rangeLabel === '24h')) {
                continue;
            }
            $events[] = $presented;
            $seen[$id.'|'.($presented['status'] ?? '').'|'.($presented['montant'] ?? '')] = true;
        }

        $closed = [];
        foreach ($log as $row) {
            if (! is_array($row)) {
                continue;
            }
            $presented = HotelFicheJournal::present($row);
            $presented['archive'] = 'Confirmée';
            $key = HotelFicheJournal::identity($presented).'|'.($presented['status'] ?? '').'|'.($presented['montant'] ?? '');
            if (self::touchedInWindow($row, $fromMs, $toMs) && ! isset($seen[$key]) && self::matches($presented, $fromMs, $toMs, $client, $responsable, $namedSearch, '')) {
                $events[] = $presented;
                $seen[$key] = true;
            }
            if (self::closedInWindow($row, $fromMs, $toMs) && self::matches($presented, $fromMs, $toMs, $client, $responsable, $namedSearch, '')) {
                $closed[] = $presented;
            }
        }

        $occupied = [];
        foreach ($resas as $num => $resa) {
            if (! is_array($resa)) {
                continue;
            }
            $st = (string) ($resa['statusChambre'] ?? '');
            if (! empty($resa['validated']) && in_array($st, ['occupee', 'reservee'], true)) {
                $presented = HotelFicheJournal::present($resa + ['num' => (string) $num]);
                $presented['archive'] = 'Confirmée';
                $keepOccupied = $rangeLabel === '24h'
                    ? self::matches($presented, 0, $toMs, $client, $responsable, true, '')
                    : self::matches($presented, $fromMs, $toMs, $client, $responsable, $namedSearch, '');
                if ($keepOccupied) {
                    $occupied[] = $presented;
                }
            }
        }

        return [
            'ok' => true,
            'generated_at' => now()->toIso8601String(),
            'from' => date('c', (int) floor($fromMs / 1000)),
            'to' => date('c', (int) floor($toMs / 1000)),
            'range' => $rangeLabel,
            'source' => 'server',
            'events' => $events,
            'occupees' => $occupied,
            'balance_sejours' => $closed,
            'counts' => [
                'events' => count($events),
                'occupees' => count($occupied),
                'balance_sejours' => count($closed),
                'non_confirmees' => count(array_filter($events, fn ($row) => ($row['archive'] ?? '') === 'Non confirmée serveur')),
            ],
        ];
    }

    /**
     * @param  array{from?: string, to?: string, month?: string, client?: string, responsable?: string}  $filters
     * @return array{0: int, 1: int, 2: string}
     */
    private static function range(array $filters, int $nowMs): array
    {
        $from = trim((string) ($filters['from'] ?? ''));
        $to = trim((string) ($filters['to'] ?? ''));
        $month = trim((string) ($filters['month'] ?? ''));
        $named = trim((string) ($filters['client'] ?? '')) !== '' || trim((string) ($filters['responsable'] ?? '')) !== '';

        if (preg_match('/^\d{4}-\d{2}$/', $month) === 1 && $from === '' && $to === '') {
            $from = $month.'-01';
            $to = date('Y-m-t', strtotime($from) ?: time());
        }

        if ($from !== '' || $to !== '') {
            $fromMs = $from !== '' ? (int) (strtotime($from.' 00:00:00') * 1000) : 0;
            $toMs = $to !== '' ? (int) (strtotime($to.' 23:59:59') * 1000) : $nowMs;
            if ($fromMs <= 0) {
                $fromMs = $toMs - (24 * 60 * 60 * 1000);
            }
            if ($toMs < $fromMs) {
                [$fromMs, $toMs] = [$toMs, $fromMs];
            }

            return [$fromMs, $toMs, 'periode'];
        }

        if ($named) {
            return [0, $nowMs + 60_000, 'recherche'];
        }

        return [$nowMs - (24 * 60 * 60 * 1000), $nowMs, '24h'];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function matches(array $row, int $fromMs, int $toMs, string $client, string $responsable, bool $namedSearch, string $capturedAt, bool $preferCapture = false): bool
    {
        if ($client !== '' && ! str_contains(mb_strtolower((string) ($row['nom'] ?? '')), $client)) {
            return false;
        }
        if ($responsable !== '' && ! str_contains(mb_strtolower((string) ($row['responsable'] ?? '')), $responsable)) {
            return false;
        }
        if ($namedSearch && $fromMs <= 0) {
            return true;
        }

        if ($preferCapture && $capturedAt !== '') {
            $captured = strtotime($capturedAt);
            if ($captured && ($captured * 1000) >= $fromMs && ($captured * 1000) <= $toMs + 60_000) {
                return true;
            }
        }

        $stamp = self::rowDayMs($row, $capturedAt);
        if ($stamp <= 0) {
            return $namedSearch;
        }

        return $stamp >= $fromMs && $stamp <= $toMs + 60_000;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function rowDayMs(array $row, string $capturedAt): int
    {
        $date = trim((string) ($row['date'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $date) === 1) {
            return (int) (strtotime(substr($date, 0, 10).' 12:00:00') * 1000);
        }
        foreach ([$row['updatedAt'] ?? null, $row['at'] ?? null, $row['closedAt'] ?? null, $capturedAt] as $value) {
            $stamp = self::stampMs($value);
            if ($stamp > 0) {
                return $stamp;
            }
            if (is_string($value) && $value !== '') {
                $parsed = strtotime($value);
                if ($parsed) {
                    return $parsed * 1000;
                }
            }
        }

        return 0;
    }

    /**
     * @param  list<array<string, mixed>>  $log
     * @param  array<string, array<string, mixed>>  $resas
     * @return array<string, true>
     */
    private static function serverIds(array $log, array $resas): array
    {
        $ids = [];
        foreach ($log as $row) {
            if (is_array($row)) {
                $ids[HotelFicheJournal::identity(HotelFicheJournal::present($row))] = true;
            }
        }
        foreach ($resas as $num => $resa) {
            if (is_array($resa)) {
                $ids[HotelFicheJournal::identity(HotelFicheJournal::present($resa + ['num' => (string) $num]))] = true;
            }
        }

        return $ids;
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
        $date = trim((string) ($row['date'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $date) === 1) {
            $stamp = (int) (strtotime(substr($date, 0, 10).' 12:00:00') * 1000);

            return $stamp >= $fromMs && $stamp <= $nowMs + 60_000;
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
        if ($stamp <= 0) {
            $date = trim((string) ($row['depart'] ?? ($row['date'] ?? '')));
            if (preg_match('/^\d{4}-\d{2}-\d{2}/', $date) === 1) {
                $stamp = (int) (strtotime(substr($date, 0, 10).' 12:00:00') * 1000);
            }
        }

        return $stamp >= $fromMs && $stamp <= $nowMs + 60_000;
    }
}
