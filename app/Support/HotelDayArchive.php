<?php

namespace App\Support;

class HotelDayArchive
{
    /**
     * @param  array{from?: string, to?: string, month?: string, jour?: string, client?: string, responsable?: string}  $filters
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
        $state = (array) (HotelState::load()['keys'] ?? []);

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
        $confirmed = [];
        $confirmedSeen = [];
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
                $presented['esp'] = self::espOf($row);
                $closed[] = $presented;
            }
            if (self::isConfirmedStay($row) && self::stayTouchesWindow($row, $fromMs, $toMs, $rangeLabel) && self::namesMatch($presented, $client, $responsable)) {
                $id = HotelFicheJournal::identity($presented);
                if (! isset($confirmedSeen[$id])) {
                    $confirmed[] = $presented;
                    $confirmedSeen[$id] = true;
                }
            }
        }

        $occupied = [];
        foreach ($resas as $num => $resa) {
            if (! is_array($resa)) {
                continue;
            }
            $st = (string) ($resa['statusChambre'] ?? '');
            $presented = HotelFicheJournal::present($resa + ['num' => (string) $num]);
            $presented['archive'] = 'Confirmée';
            if (! empty($resa['validated']) && in_array($st, ['occupee', 'reservee'], true)) {
                $keepOccupied = $rangeLabel === '24h'
                    ? self::namesMatch($presented, $client, $responsable)
                    : (self::stayOverlapsWindow($resa, $fromMs, $toMs) && self::namesMatch($presented, $client, $responsable));
                if ($keepOccupied) {
                    $presented['esp'] = self::espOf($resa);
                    $occupied[] = $presented;
                }
            }
            if (self::isConfirmedStay($resa) && self::stayTouchesWindow($resa, $fromMs, $toMs, $rangeLabel) && self::namesMatch($presented, $client, $responsable)) {
                $id = HotelFicheJournal::identity($presented);
                if (! isset($confirmedSeen[$id])) {
                    $confirmed[] = $presented;
                    $confirmedSeen[$id] = true;
                }
            }
        }

        $stays = self::stayRecords($log, $resas);
        $bcMeta = self::asMap($state['aj_bc_meta'] ?? []);
        $bpMeta = self::asMap($state['aj_bp_meta'] ?? []);

        $balanceClients = [];
        $balancePaiement = [];
        $fichesClients = [];
        $clientSeen = [];
        foreach ($stays as $stay) {
            if (! self::stayTouchesWindow($stay, $fromMs, $toMs, $rangeLabel)) {
                continue;
            }
            $presented = HotelFicheJournal::present($stay);
            if (! self::namesMatch($presented, $client, $responsable)) {
                continue;
            }
            $uid = (string) ($stay['uid'] ?? ($stay['id'] ?? ''));
            $meta = $bcMeta[$uid] ?? $bcMeta[(string) ($stay['id'] ?? '')] ?? [];
            if (! empty($meta['deleted'])) {
                continue;
            }
            $balanceClients[] = [
                'date' => (string) ($stay['date'] ?? ''),
                'ref' => (string) ($presented['ref'] ?? ''),
                'nom' => (string) ($presented['nom'] ?? ''),
                'num' => (string) ($presented['num'] ?? ''),
                'nuits' => $stay['nuits'] ?? '',
                'tarif' => $stay['tarif'] ?? '',
                'montant' => $presented['montant'] ?? '',
                'paye' => $meta['paye'] ?? ($presented['paye'] ?? ''),
                'type' => (string) ($meta['type'] ?? ($stay['type'] ?? '')),
                'solde' => $presented['solde'] ?? '',
            ];
            $hidePay = $bpMeta[$uid] ?? $bpMeta[(string) ($stay['id'] ?? '')] ?? [];
            if (empty($hidePay['deleted'])) {
                $balancePaiement[] = [
                    'date' => (string) ($stay['date'] ?? ''),
                    'ref' => (string) ($presented['ref'] ?? ''),
                    'nom' => (string) ($presented['nom'] ?? ''),
                    'montant' => $meta['paye'] ?? ($presented['paye'] ?? ''),
                    'type' => (string) ($meta['type'] ?? ($stay['type'] ?? '')),
                    'nreg' => (string) ($stay['nreg'] ?? ''),
                    'bnq' => (string) ($stay['bnq'] ?? ''),
                    'tire' => (string) ($stay['tire'] ?? ''),
                    'encaisse' => (string) ($stay['encaisse'] ?? ''),
                    'solde' => $presented['solde'] ?? '',
                ];
            }
            $clientKey = mb_strtolower(trim((string) ($stay['cin'] ?? '')).'|'.trim((string) ($presented['nom'] ?? '')));
            if ($clientKey !== '|' && ! isset($clientSeen[$clientKey])) {
                $clientSeen[$clientKey] = true;
                $fichesClients[] = [
                    'nom' => (string) ($presented['nom'] ?? ''),
                    'cin' => (string) ($stay['cin'] ?? ''),
                    'nationalite' => (string) ($stay['nationalite'] ?? ''),
                    'tel' => (string) ($stay['tel'] ?? ''),
                    'num' => (string) ($presented['num'] ?? ''),
                    'date' => (string) ($stay['date'] ?? ''),
                    'depart' => (string) ($stay['depart'] ?? ''),
                    'responsable' => (string) ($presented['responsable'] ?? ''),
                ];
            }
        }

        $factures = self::filterList($state['aj_fact_clt'] ?? [], $fromMs, $toMs, $client, ['date', 'arrDate'], ['nom']);
        $recettes = self::filterList($state['aj_restau_recettes'] ?? [], $fromMs, $toMs, '', ['date']);
        $etats = self::filterList($state['aj_etat_cmd'] ?? [], $fromMs, $toMs, $client, ['date'], ['frnsNom', 'envoyePar']);
        $bons = self::filterList($state['aj_bons'] ?? [], $fromMs, $toMs, $client, ['date'], ['frnsNom']);
        $reglements = self::filterList($state['aj_regls'] ?? [], $fromMs, $toMs, $client, ['date'], ['tire', 'ref']);

        // Payé / solde de chaque bon d'achat : tous les règlements payés rattachés au bon, quelle que soit leur date.
        $paidByBon = [];
        $allRegls = $state['aj_regls'] ?? [];
        foreach (is_array($allRegls) ? $allRegls : (array) $allRegls as $regl) {
            if (! is_array($regl) || ! empty($regl['_deleted']) || (string) ($regl['bonId'] ?? '') === '') {
                continue;
            }
            if ((string) ($regl['statut'] ?? 'paye') !== 'paye') {
                continue;
            }
            $paidByBon[(string) $regl['bonId']] = ($paidByBon[(string) $regl['bonId']] ?? 0) + (float) ($regl['montant'] ?? 0);
        }
        foreach ($bons as $i => $bon) {
            $total = (float) ($bon['total'] ?? 0);
            $paid = min($total, (float) ($paidByBon[(string) ($bon['id'] ?? '')] ?? 0));
            $bons[$i]['paye'] = round($paid, 2);
            $bons[$i]['solde'] = round($total - $paid, 2);
            unset($bons[$i]['lines']);
        }

        $commandesApp = [];
        try {
            // Toutes les commandes de la période, archivées comprises (la cloche, elle, n'affiche que les récentes).
            $orders = \App\Models\RestauOrder::query()
                ->whereBetween('ordered_at', [date('Y-m-d H:i:s', (int) floor($fromMs / 1000)), date('Y-m-d H:i:s', (int) floor($toMs / 1000))])
                ->orderByDesc('ordered_at')->limit(5000)->get()
                ->map(fn ($o) => RestauOrders::toArray($o))->all();
        } catch (\Throwable) {
            $orders = [];
        }
        foreach ($orders as $order) {
            $at = (string) ($order['at'] ?? '');
            $day = $at !== '' ? \Illuminate\Support\Carbon::parse($at)->setTimezone('Africa/Casablanca')->format('Y-m-d') : '';
            if ($day === '') {
                continue;
            }
            $cl = is_array($order['client'] ?? null) ? $order['client'] : [];
            if ($client !== '' && ! str_contains(mb_strtolower((string) ($cl['nom'] ?? '')), $client)) {
                continue;
            }
            $commandesApp[] = [
                'date' => $day,
                'num' => (string) ($order['num'] ?? ''),
                'nom' => (string) ($cl['nom'] ?? ''),
                'tel' => (string) ($cl['tel'] ?? ''),
                'mode' => (string) ($cl['mode_label'] ?? ($cl['mode'] ?? '')),
                'lieu' => trim((string) ($cl['lieu'] ?? '').' '.(string) ($cl['note'] ?? '')),
                'montant' => $order['total'] ?? 0,
                'status' => (string) ($order['status'] ?? ''),
            ];
        }
        $stock = self::filterList($state['aj_stock_mv'] ?? [], $fromMs, $toMs, $client, ['date'], ['produit', 'frnsNom', 'nom']);
        $web = [];
        foreach (HotelWebReservations::load()['items'] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $day = (string) ($item['arrivee'] ?? ($item['date'] ?? ($item['at'] ?? '')));
            if (! self::dateInWindow($day, $fromMs, $toMs) && ! self::dateInWindow((string) ($item['at'] ?? ''), $fromMs, $toMs)) {
                continue;
            }
            if ($client !== '' && ! str_contains(mb_strtolower((string) ($item['nom'] ?? '')), $client)) {
                continue;
            }
            $web[] = [
                'ref' => (string) ($item['ref'] ?? ($item['id'] ?? '')),
                'nom' => (string) ($item['nom'] ?? ''),
                'num' => (string) ($item['num'] ?? ''),
                'date' => (string) ($item['arrivee'] ?? ($item['date'] ?? '')),
                'depart' => (string) ($item['depart'] ?? ''),
                'tel' => (string) ($item['tel'] ?? ''),
                'status' => (string) ($item['status'] ?? ''),
                'montant' => $item['price'] ?? '',
            ];
        }

        return [
            'ok' => true,
            'generated_at' => now()->toIso8601String(),
            'from' => date('c', (int) floor($fromMs / 1000)),
            'to' => date('c', (int) floor($toMs / 1000)),
            'range' => $rangeLabel,
            'source' => 'server',
            'events' => $events,
            'reservations' => $confirmed,
            'occupees' => $occupied,
            'balance_sejours' => $closed,
            'balance_paiement' => $balancePaiement,
            'balance_clients' => $balanceClients,
            'fiches_clients' => $fichesClients,
            'factures_clients' => $factures,
            'recettes' => $recettes,
            'etats_commande' => $etats,
            'bons' => $bons,
            'reglements_achats' => $reglements,
            'mouvements_stock' => $stock,
            'reservations_web' => $web,
            'commandes_app' => $commandesApp,
            'counts' => [
                'commandes_app' => count($commandesApp),
                'events' => count($events),
                'reservations' => count($confirmed),
                'occupees' => count($occupied),
                'balance_sejours' => count($closed),
                'balance_paiement' => count($balancePaiement),
                'balance_clients' => count($balanceClients),
                'fiches_clients' => count($fichesClients),
                'factures_clients' => count($factures),
                'recettes' => count($recettes),
                'etats_commande' => count($etats),
                'bons' => count($bons),
                'reglements_achats' => count($reglements),
                'mouvements_stock' => count($stock),
                'reservations_web' => count($web),
                'non_confirmees' => count(array_filter($events, fn ($row) => ($row['archive'] ?? '') === 'Non confirmée serveur')),
            ],
        ];
    }

    /**
     * @param  array{from?: string, to?: string, month?: string, jour?: string, client?: string, responsable?: string}  $filters
     * @return array{0: int, 1: int, 2: string}
     */
    private static function range(array $filters, int $nowMs): array
    {
        $jour = trim((string) ($filters['jour'] ?? ''));
        $from = trim((string) ($filters['from'] ?? ''));
        $to = trim((string) ($filters['to'] ?? ''));
        $month = trim((string) ($filters['month'] ?? ''));
        $named = trim((string) ($filters['client'] ?? '')) !== '' || trim((string) ($filters['responsable'] ?? '')) !== '';

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $jour) === 1) {
            $from = $jour;
            $to = $jour;
        }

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

            return [$fromMs, $toMs, $jour !== '' ? 'jour' : 'periode'];
        }

        if ($named) {
            return [0, $nowMs + 60_000, 'recherche'];
        }

        return [$nowMs - (24 * 60 * 60 * 1000), $nowMs, '24h'];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function namesMatch(array $row, string $client, string $responsable): bool
    {
        if ($client !== '' && ! str_contains(mb_strtolower((string) ($row['nom'] ?? '')), $client)) {
            return false;
        }
        if ($responsable !== '' && ! str_contains(mb_strtolower((string) ($row['responsable'] ?? '')), $responsable)) {
            return false;
        }

        return true;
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

    /**
     * Part d'un séjour réglée en espèces : lignes de paiement « Esp / Espèces », sinon le type global du séjour.
     *
     * @param  array<string, mixed>  $row
     */
    private static function espOf(array $row): float
    {
        $isEsp = fn ($t): bool => preg_match('/^esp/iu', trim((string) $t)) === 1;
        $lines = is_array($row['paiements'] ?? null) ? $row['paiements'] : [];
        if ($lines !== []) {
            $sum = 0.0;
            foreach ($lines as $line) {
                if (is_array($line) && $isEsp($line['type'] ?? '')) {
                    $sum += (float) ($line['montant'] ?? 0);
                }
            }

            return round($sum, 2);
        }

        return $isEsp($row['type'] ?? '') ? round((float) ($row['paye'] ?? ($row['mnt'] ?? 0)), 2) : 0.0;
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

    /**
     * @param  array<string, mixed>  $row
     */
    private static function isConfirmedStay(array $row): bool
    {
        if (! empty($row['cancelled'])) {
            return false;
        }

        return ! empty($row['validated']) || ! empty($row['closed']) || (($row['statusChambre'] ?? '') === 'terminee');
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function stayTouchesWindow(array $row, int $fromMs, int $toMs, string $rangeLabel): bool
    {
        if ($rangeLabel === '24h') {
            return self::touchedInWindow($row, $fromMs, $toMs) || self::stayOverlapsWindow($row, $fromMs, $toMs);
        }

        return self::stayOverlapsWindow($row, $fromMs, $toMs) || self::touchedInWindow($row, $fromMs, $toMs);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function stayOverlapsWindow(array $row, int $fromMs, int $toMs): bool
    {
        $start = self::dayStartMs((string) ($row['date'] ?? ''));
        $endRaw = trim((string) ($row['depart'] ?? ''));
        $end = $endRaw !== '' ? self::dayStartMs($endRaw) : $toMs;
        if ($start <= 0) {
            return self::touchedInWindow($row, $fromMs, $toMs);
        }
        if ($end < $start) {
            $end = $start;
        }

        return $start <= $toMs && $end >= $fromMs;
    }

    private static function dayStartMs(string $value): int
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1) {
            return (int) (strtotime(substr($value, 0, 10).' 00:00:00') * 1000);
        }
        $parsed = strtotime($value);

        return $parsed ? $parsed * 1000 : 0;
    }

    private static function dateInWindow(string $value, int $fromMs, int $toMs): bool
    {
        $stamp = self::dayStartMs($value);
        if ($stamp <= 0) {
            $parsed = strtotime($value);
            $stamp = $parsed ? $parsed * 1000 : 0;
        }
        if ($stamp <= 0) {
            return false;
        }

        return $stamp >= $fromMs && $stamp <= $toMs;
    }

    /**
     * @param  list<array<string, mixed>>  $log
     * @param  array<string, array<string, mixed>>  $resas
     * @return list<array<string, mixed>>
     */
    private static function stayRecords(array $log, array $resas): array
    {
        $rows = [];
        $seen = [];
        foreach ($resas as $num => $resa) {
            if (! is_array($resa) || ! self::isConfirmedStay($resa)) {
                continue;
            }
            $resa['num'] = (string) ($resa['num'] ?? $num);
            $id = HotelFicheJournal::identity(HotelFicheJournal::present($resa));
            $rows[] = $resa;
            $seen[$id] = true;
        }
        foreach ($log as $row) {
            if (! is_array($row) || ! self::isConfirmedStay($row)) {
                continue;
            }
            $id = HotelFicheJournal::identity(HotelFicheJournal::present($row));
            if (isset($seen[$id])) {
                continue;
            }
            $rows[] = $row;
            $seen[$id] = true;
        }

        return $rows;
    }

    /**
     * @param  list<string>  $dateKeys
     * @param  list<string>  $nameKeys
     * @return list<array<string, mixed>>
     */
    private static function filterList(mixed $raw, int $fromMs, int $toMs, string $needle, array $dateKeys, array $nameKeys = []): array
    {
        if (is_object($raw)) {
            $raw = (array) $raw;
        }
        if (! is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $row) {
            if (! is_array($row) || ! empty($row['_deleted'])) {
                continue;
            }
            $inWindow = false;
            foreach ($dateKeys as $key) {
                if (self::dateInWindow((string) ($row[$key] ?? ''), $fromMs, $toMs)) {
                    $inWindow = true;
                    break;
                }
            }
            if (! $inWindow) {
                continue;
            }
            if ($needle !== '' && $nameKeys !== []) {
                $hit = false;
                foreach ($nameKeys as $key) {
                    if (str_contains(mb_strtolower((string) ($row[$key] ?? '')), $needle)) {
                        $hit = true;
                        break;
                    }
                }
                if (! $hit) {
                    continue;
                }
            }
            unset($row['photo'], $row['photos'], $row['idDoc']);
            $out[] = $row;
        }

        return $out;
    }
}
