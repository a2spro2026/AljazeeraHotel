<?php

namespace App\Support;

use App\Mail\DirectionStayArchiveMail;
use App\Models\HotelUser;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;

class HotelStayArchive
{
    public static function dir(): string
    {
        return storage_path('app/archive_sejours');
    }

    public static function indexPath(): string
    {
        return self::dir().'/index.json';
    }

    /** @return list<array<string, mixed>> */
    public static function list(): array
    {
        $rows = self::index();
        $chrono = $rows;
        usort($chrono, fn ($a, $b) => strcmp((string) ($a['id'] ?? ''), (string) ($b['id'] ?? '')));
        $numbers = [];
        foreach ($chrono as $i => $row) {
            $numbers[(string) ($row['id'] ?? '')] = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
        }
        usort($rows, fn ($a, $b) => strcmp((string) ($b['id'] ?? ''), (string) ($a['id'] ?? '')));

        return array_map(function (array $row) use ($numbers) {
            $id = (string) ($row['id'] ?? '');
            $numero = $numbers[$id] ?? '01';
            [$date, $period] = self::labels($id, $row);

            return [
                'id' => $id,
                'numero' => $numero,
                'title' => 'Archive journalier '.$numero,
                'date' => $date,
                'period' => $period,
                'emailed' => ! empty($row['emailed']),
            ];
        }, $rows);
    }

    public static function pdfPath(string $id): ?string
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $id)) {
            return null;
        }
        $path = self::dir().'/'.$id.'.pdf';

        return File::exists($path) ? $path : null;
    }

    /** Crée les PDF des journées déjà closes (9h → 9h) et retente l'envoi. */
    public static function catchUp(?Carbon $now = null): void
    {
        $now = ($now ?? HotelExercice::clock())->copy()->timezone(HotelExercice::HOTEL_TZ);
        $latestEnd = self::latestClosedEnd($now);
        $index = self::index();
        $known = [];
        foreach ($index as $row) {
            $known[(string) ($row['id'] ?? '')] = true;
        }

        $ends = [];
        if ($known === []) {
            $ends[] = $latestEnd->copy();
        } else {
            $ids = array_keys($known);
            sort($ids);
            $cursor = Carbon::parse(end($ids).' 09:00:00', HotelExercice::HOTEL_TZ)->addDay();
            while ($cursor->lte($latestEnd)) {
                $ends[] = $cursor->copy();
                $cursor->addDay();
            }
        }

        foreach ($ends as $end) {
            $id = $end->toDateString();
            if (isset($known[$id]) && File::exists(self::dir().'/'.$id.'.pdf')) {
                continue;
            }
            self::writeWindow($end);
        }

        self::refreshSheets();
        self::retryEmails();
    }

    private static function latestClosedEnd(Carbon $now): Carbon
    {
        $end = $now->copy()->setTime(9, 0, 0);
        if ($now->lt($end)) {
            $end->subDay();
        }

        return $end;
    }

    private static function writeWindow(Carbon $end, ?array $previous = null): void
    {
        $start = $end->copy()->subDay();
        $id = $end->toDateString();
        $numero = self::numeroFor($id);
        $title = 'Archive journalier '.$numero;
        $period = 'du '.$start->format('d/m/Y H:i').' au '.$end->format('d/m/Y H:i');
        File::ensureDirectoryExists(self::dir());
        $pdf = self::buildPdf($start, $end, $title, $period);
        File::put(self::dir().'/'.$id.'.pdf', $pdf);

        $index = array_values(array_filter(self::index(), fn ($row) => (string) ($row['id'] ?? '') !== $id));
        $index[] = [
            'id' => $id,
            'title' => $title,
            'date' => $start->format('d/m/Y'),
            'period' => $period,
            'created_at' => (string) ($previous['created_at'] ?? HotelExercice::clock()->toIso8601String()),
            'emailed' => ! empty($previous['emailed']),
            'emailed_at' => $previous['emailed_at'] ?? null,
            'style' => 5,
        ];
        self::writeIndex($index);
        if (empty($previous['emailed'])) {
            self::sendOne($id);
        }
    }

    private static function refreshSheets(): void
    {
        foreach (self::index() as $row) {
            $id = (string) ($row['id'] ?? '');
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $id)) {
                continue;
            }
            if ((int) ($row['style'] ?? 0) >= 5 && File::exists(self::dir().'/'.$id.'.pdf')) {
                continue;
            }
            self::writeWindow(Carbon::parse($id.' 09:00:00', HotelExercice::HOTEL_TZ), $row);
        }
    }

    private static function numeroFor(string $id): string
    {
        $ids = [];
        foreach (self::index() as $row) {
            $ids[] = (string) ($row['id'] ?? '');
        }
        if (! in_array($id, $ids, true)) {
            $ids[] = $id;
        }
        $ids = array_values(array_unique(array_filter($ids)));
        sort($ids);
        $pos = array_search($id, $ids, true);

        return str_pad((string) (($pos === false ? 0 : $pos) + 1), 2, '0', STR_PAD_LEFT);
    }

    /** @return array{0: string, 1: string} */
    private static function labels(string $id, array $row): array
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $id)) {
            return [(string) ($row['date'] ?? ''), (string) ($row['period'] ?? '')];
        }
        $end = Carbon::parse($id.' 09:00:00', HotelExercice::HOTEL_TZ);
        $start = $end->copy()->subDay();

        return [
            $start->format('d/m/Y'),
            'du '.$start->format('d/m/Y H:i').' au '.$end->format('d/m/Y H:i'),
        ];
    }

    private static function buildPdf(Carbon $start, Carbon $end, string $title, string $period): string
    {
        $data = self::collect($start, $end);
        $pdf = new SimplePdf;
        $pdf->brand('AL JAZEERA HOTEL', $title, 'Période '.$period.'   ·   Heure de l’hôtel');
        $pdf->addPage();

        $stayHead = ['Réf', 'Ch', 'Client', 'Arrivée', 'Départ', 'Montant', 'Payé', 'Solde'];
        $stayW = [78, 42, 250, 78, 78, 86, 86, 87];
        $stayA = ['left', 'left', 'left', 'left', 'left', 'right', 'right', 'right'];

        $pdf->section('1. C-occupées');
        $pdf->table($stayHead, $data['occupees'], $stayW, $stayA);
        $pdf->total(self::stayTotalLine($data['occupeesTotal']));

        $pdf->section('2. Balance séjours');
        $pdf->table($stayHead, $data['balance_sejours'], $stayW, $stayA);
        $pdf->total(self::stayTotalLine($data['balanceSejoursTotal']));

        $pdf->section('3. Balance clients');
        $pdf->table($stayHead, $data['balance_clients'], $stayW, $stayA);
        $pdf->total(self::stayTotalLine($data['balanceClientsTotal']));

        $pdf->section('4. Factures');
        $pdf->table(
            ['Date', 'N°', 'Client', 'Montant', 'Statut'],
            $data['factures'],
            [110, 120, 335, 110, 110],
            ['left', 'left', 'left', 'right', 'left']
        );
        $pdf->total('Total factures : '.$data['facturesTotal']);

        $pdf->section('5. Bon d’achat');
        $pdf->table(
            ['Date', 'N°', 'Fournisseur', 'Total', 'Payé', 'Solde'],
            $data['bons'],
            [90, 80, 355, 86, 87, 87],
            ['left', 'left', 'left', 'right', 'right', 'right']
        );
        $pdf->total('Total bons : '.$data['bonsTotal'].'   ·   Payé '.$data['bonsPaye'].'   ·   Solde '.$data['bonsSolde']);

        $pdf->section('6. Pointage');
        $pdf->table(
            ['Nom', 'Statut', 'Arrivée', 'Départ'],
            $data['pointage'],
            [360, 145, 140, 140]
        );
        $pdf->total('Total pointage : '.count($data['pointage']));

        $pdf->section('7. Etat caisse');
        $pdf->table(
            ['Date', 'Libellé', 'Type', 'Montant'],
            $data['caisse'],
            [110, 415, 120, 140],
            ['left', 'left', 'left', 'right']
        );
        $pdf->total('Total caisse : '.$data['caisseTotal']);

        $pdf->section('8. Etat crédit');
        $pdf->table(
            ['Réf', 'Ch', 'Client', 'Mode', 'Montant', 'Payé', 'Solde'],
            $data['credits'],
            [90, 50, 280, 90, 90, 90, 95],
            ['left', 'left', 'left', 'left', 'right', 'right', 'right']
        );
        $pdf->total('Total crédit : '.$data['creditTotal']);

        $pdf->section('9. Recettes restaurant');
        $pdf->table(
            ['Date', 'N°', 'Montant'],
            $data['recettes'],
            [180, 180, 160],
            ['left', 'left', 'right']
        );
        $pdf->total('Total recettes : '.$data['recettesTotal']);

        $pdf->summary('Synthèse Direction', [
            ['Total caisse', $data['caisseTotal'].' DH'],
            ['Total crédit', $data['creditTotal'].' DH'],
            ['Total recettes', $data['recettesTotal'].' DH'],
        ]);

        return $pdf->output();
    }

    /**
     * @return array{
     *     occupees: list<list<string>>,
     *     occupeesTotal: array{montant: float, paye: float, solde: float},
     *     balance_sejours: list<list<string>>,
     *     balanceSejoursTotal: array{montant: float, paye: float, solde: float},
     *     balance_clients: list<list<string>>,
     *     balanceClientsTotal: array{montant: float, paye: float, solde: float},
     *     factures: list<list<string>>,
     *     facturesTotal: string,
     *     bons: list<list<string>>,
     *     bonsTotal: string,
     *     bonsPaye: string,
     *     bonsSolde: string,
     *     pointage: list<list<string>>,
     *     caisse: list<list<string>>,
     *     caisseTotal: string,
     *     credits: list<list<string>>,
     *     creditTotal: string,
     *     recettes: list<list<string>>,
     *     recettesTotal: string
     * }
     */
    private static function collect(Carbon $start, Carbon $end): array
    {
        $fromMs = $start->getTimestamp() * 1000;
        $toMs = $end->getTimestamp() * 1000;
        $day = $start->toDateString();

        $payload = HotelReservations::load();
        $stays = self::stayRecords(
            is_array($payload['log'] ?? null) ? $payload['log'] : [],
            is_array($payload['resas'] ?? null) ? $payload['resas'] : []
        );
        $state = (array) ((HotelState::load()['keys'] ?? []) ?: []);
        $bcMeta = self::asMap($state['aj_bc_meta'] ?? []);

        $occupees = [];
        $balanceSejours = [];
        $balanceClients = [];
        $occupeesTotal = ['montant' => 0.0, 'paye' => 0.0, 'solde' => 0.0];
        $balanceSejoursTotal = ['montant' => 0.0, 'paye' => 0.0, 'solde' => 0.0];
        $balanceClientsTotal = ['montant' => 0.0, 'paye' => 0.0, 'solde' => 0.0];
        $facturesTotal = 0.0;
        $bonsTotal = 0.0;
        $bonsPaye = 0.0;
        $bonsSolde = 0.0;
        $credits = [];
        $caisse = [];
        $caisseTotal = 0.0;
        $creditTotal = 0.0;
        $seenOcc = [];
        $seenClosed = [];
        $seenClient = [];
        $seenCredit = [];

        foreach ($stays as $row) {
            if (! is_array($row) || empty($row['validated']) || ! empty($row['cancelled'])) {
                continue;
            }
            $status = (string) ($row['statusChambre'] ?? $row['statut'] ?? '');
            if (in_array($status, ['annulee'], true)) {
                continue;
            }
            $key = (string) ($row['uid'] ?? $row['ref'] ?? $row['id'] ?? $row['num'] ?? '');
            $montant = round((float) ($row['montant'] ?? $row['total'] ?? 0), 2);
            $paye = round((float) ($row['paye'] ?? $row['mnt'] ?? 0), 2);
            $solde = round((float) ($row['solde'] ?? ($montant - $paye)), 2);
            $line = self::stayLine($row, $montant, $paye, $solde);
            $touches = self::stayTouchesWindow($row, $fromMs, $toMs, $day);

            if ($touches && $status !== 'reservee' && ($key === '' || ! isset($seenOcc[$key]))) {
                $occupees[] = $line;
                self::addStayTotal($occupeesTotal, $montant, $paye, $solde);
                if ($key !== '') {
                    $seenOcc[$key] = true;
                }
            }

            if (self::closedInWindow($row, $fromMs, $toMs) && ($key === '' || ! isset($seenClosed[$key]))) {
                $balanceSejours[] = $line;
                self::addStayTotal($balanceSejoursTotal, $montant, $paye, $solde);
                if ($key !== '') {
                    $seenClosed[$key] = true;
                }
            }

            $uid = (string) ($row['uid'] ?? $row['id'] ?? '');
            $meta = $bcMeta[$uid] ?? $bcMeta[(string) ($row['id'] ?? '')] ?? [];
            if ($touches && empty($meta['deleted']) && ($key === '' || ! isset($seenClient[$key]))) {
                $balanceClients[] = $line;
                self::addStayTotal($balanceClientsTotal, $montant, $paye, $solde);
                if ($key !== '') {
                    $seenClient[$key] = true;
                }
            }

            $mode = trim((string) ($row['type'] ?? ''));
            $credit = $solde > 0.009 || preg_match('/^en\s*compte$/i', $mode) === 1;
            if ($touches && $credit && ($key === '' || ! isset($seenCredit[$key]))) {
                $credits[] = [
                    (string) ($row['ref'] ?? $row['id'] ?? ''),
                    (string) ($row['num'] ?? ''),
                    (string) ($row['nom'] ?? ''),
                    $mode !== '' ? $mode : '—',
                    self::money($montant),
                    self::money($paye),
                    self::money($solde),
                ];
                $creditTotal += max(0, $solde);
                if ($key !== '') {
                    $seenCredit[$key] = true;
                }
            }

            foreach (self::cashLines($row, $fromMs, $toMs, $day) as $cash) {
                $caisse[] = $cash['line'];
                $caisseTotal += $cash['montant'];
            }
        }

        $factures = [];
        foreach (self::rows($state['aj_fact_clt'] ?? []) as $facture) {
            if (! self::datedInWindow($facture, ['date', 'arrDate'], $fromMs, $toMs, $day)) {
                continue;
            }
            $montant = round((float) ($facture['ttc'] ?? $facture['montant'] ?? $facture['total'] ?? 0), 2);
            $facturesTotal += $montant;
            $factures[] = [
                self::frDate((string) ($facture['date'] ?? '')),
                (string) ($facture['num'] ?? $facture['id'] ?? ''),
                (string) ($facture['nom'] ?? ''),
                self::money($montant),
                (string) ($facture['statut'] ?? $facture['status'] ?? '—'),
            ];
        }

        $paidByBon = [];
        foreach (self::rows($state['aj_regls'] ?? []) as $regl) {
            if ((string) ($regl['bonId'] ?? '') === '' || (string) ($regl['statut'] ?? 'paye') !== 'paye') {
                continue;
            }
            $paidByBon[(string) $regl['bonId']] = ($paidByBon[(string) $regl['bonId']] ?? 0) + (float) ($regl['montant'] ?? 0);
        }
        $bons = [];
        foreach (self::rows($state['aj_bons'] ?? []) as $bon) {
            if (! self::datedInWindow($bon, ['date'], $fromMs, $toMs, $day)) {
                continue;
            }
            $total = round((float) ($bon['total'] ?? 0), 2);
            $paid = min($total, round((float) ($paidByBon[(string) ($bon['id'] ?? '')] ?? 0), 2));
            $bonsTotal += $total;
            $bonsPaye += $paid;
            $bonsSolde += $total - $paid;
            $bons[] = [
                self::frDate((string) ($bon['date'] ?? '')),
                (string) ($bon['num'] ?? $bon['id'] ?? ''),
                (string) ($bon['frnsNom'] ?? ''),
                self::money($total),
                self::money($paid),
                self::money($total - $paid),
            ];
        }

        $pointage = [];
        foreach ((HotelPresence::load()['entries'] ?? []) as $entry) {
            $entry = (array) $entry;
            if (substr((string) ($entry['date'] ?? ''), 0, 10) !== $day) {
                continue;
            }
            $pointage[] = [
                (string) ($entry['nom'] ?? $entry['login'] ?? ''),
                (string) ($entry['statut'] ?? ''),
                (string) ($entry['arrivee'] ?? ''),
                (string) ($entry['depart'] ?? ''),
            ];
        }

        foreach (self::rows($state['aj_mon_suivi'] ?? []) as $mvt) {
            if (! self::datedInWindow($mvt, ['date', 'encaiss'], $fromMs, $toMs, $day)) {
                continue;
            }
            $type = trim((string) ($mvt['type'] ?? $mvt['mode'] ?? ''));
            if ($type !== '' && preg_match('/esp|caisse/i', $type) !== 1) {
                continue;
            }
            $montant = round((float) ($mvt['montant'] ?? 0), 2);
            if ($montant <= 0.009) {
                continue;
            }
            $caisse[] = [
                self::frDate((string) ($mvt['date'] ?? '')),
                (string) ($mvt['description'] ?? $mvt['libelle'] ?? $mvt['beneficiaire'] ?? 'Suivi monétaire'),
                $type !== '' ? $type : 'Esp',
                self::money($montant),
            ];
            $caisseTotal += $montant;
        }

        $recettes = [];
        $recettesTotal = 0.0;
        foreach (self::rows($state['aj_restau_recettes'] ?? []) as $recette) {
            if (! self::datedInWindow($recette, ['date'], $fromMs, $toMs, $day)) {
                continue;
            }
            $montant = round((float) ($recette['montant'] ?? 0), 2);
            $recettesTotal += $montant;
            $recettes[] = [
                self::frDate((string) ($recette['date'] ?? '')),
                (string) ($recette['num'] ?? $recette['id'] ?? ''),
                self::money($montant),
            ];
            $caisse[] = [
                self::frDate((string) ($recette['date'] ?? '')),
                'Recette restaurant '.(string) ($recette['num'] ?? $recette['id'] ?? ''),
                'Esp',
                self::money($montant),
            ];
            $caisseTotal += $montant;
        }

        return [
            'occupees' => $occupees,
            'occupeesTotal' => $occupeesTotal,
            'balance_sejours' => $balanceSejours,
            'balanceSejoursTotal' => $balanceSejoursTotal,
            'balance_clients' => $balanceClients,
            'balanceClientsTotal' => $balanceClientsTotal,
            'factures' => $factures,
            'facturesTotal' => self::money($facturesTotal),
            'bons' => $bons,
            'bonsTotal' => self::money($bonsTotal),
            'bonsPaye' => self::money($bonsPaye),
            'bonsSolde' => self::money($bonsSolde),
            'pointage' => $pointage,
            'caisse' => $caisse,
            'caisseTotal' => self::money($caisseTotal),
            'credits' => $credits,
            'creditTotal' => self::money($creditTotal),
            'recettes' => $recettes,
            'recettesTotal' => self::money($recettesTotal),
        ];
    }

    /** @param  array{montant: float, paye: float, solde: float}  $total */
    private static function addStayTotal(array &$total, float $montant, float $paye, float $solde): void
    {
        $total['montant'] += $montant;
        $total['paye'] += $paye;
        $total['solde'] += $solde;
    }

    /** @param  array{montant: float, paye: float, solde: float}  $total */
    private static function stayTotalLine(array $total): string
    {
        return 'Total  Montant '.self::money($total['montant']).'   ·   Payé '.self::money($total['paye']).'   ·   Solde '.self::money($total['solde']);
    }

    /** @return list<string> */
    private static function stayLine(array $row, float $montant, float $paye, float $solde): array
    {
        return [
            (string) ($row['ref'] ?? $row['id'] ?? ''),
            (string) ($row['num'] ?? ''),
            (string) ($row['nom'] ?? ''),
            self::frDate((string) ($row['date'] ?? '')),
            self::frDate((string) ($row['depart'] ?? '')),
            self::money($montant),
            self::money($paye),
            self::money($solde),
        ];
    }

    /** @return list<array{line: list<string>, montant: float}> */
    private static function cashLines(array $row, int $fromMs, int $toMs, string $day): array
    {
        $out = [];
        $label = trim(((string) ($row['ref'] ?? $row['id'] ?? '')).' '.(string) ($row['nom'] ?? ''));
        $lines = is_array($row['paiements'] ?? null) ? $row['paiements'] : [];
        if ($lines === []) {
            $type = (string) ($row['type'] ?? '');
            $montant = round((float) ($row['paye'] ?? $row['mnt'] ?? 0), 2);
            if (self::isCash($type) && $montant > 0.009 && self::paymentInWindow($row, $fromMs, $toMs, $day)) {
                $out[] = [
                    'line' => [self::frDate((string) ($row['encaisse'] ?? $row['date'] ?? $day)), $label !== '' ? $label : 'Séjour', 'Esp', self::money($montant)],
                    'montant' => $montant,
                ];
            }

            return $out;
        }
        foreach ($lines as $pay) {
            if (! is_array($pay) || ! self::isCash((string) ($pay['type'] ?? $row['type'] ?? ''))) {
                continue;
            }
            $montant = round((float) ($pay['montant'] ?? $pay['mnt'] ?? 0), 2);
            if ($montant <= 0.009 || ! self::paymentInWindow($pay + ['date' => $row['date'] ?? '', 'encaisse' => $pay['encaisse'] ?? $row['encaisse'] ?? ''], $fromMs, $toMs, $day)) {
                continue;
            }
            $when = (string) ($pay['encaisse'] ?? $pay['date'] ?? $row['encaisse'] ?? $row['date'] ?? $day);
            $out[] = [
                'line' => [self::frDate($when), $label !== '' ? $label : 'Séjour', 'Esp', self::money($montant)],
                'montant' => $montant,
            ];
        }

        return $out;
    }

    private static function paymentInWindow(array $row, int $fromMs, int $toMs, string $day): bool
    {
        foreach (['encaisse', 'date', 'payeLe'] as $key) {
            $value = substr((string) ($row[$key] ?? ''), 0, 10);
            if ($value === $day) {
                return true;
            }
        }
        $stamp = self::stampMs($row['at'] ?? 0);

        return $stamp >= $fromMs && $stamp < $toMs;
    }

    private static function isCash(string $type): bool
    {
        return preg_match('/^\s*esp/i', $type) === 1;
    }

    private static function stayTouchesWindow(array $row, int $fromMs, int $toMs, string $day): bool
    {
        foreach (['closedAt', 'at', 'updatedAt'] as $key) {
            $stamp = self::stampMs($row[$key] ?? 0);
            if ($stamp >= $fromMs && $stamp < $toMs) {
                return true;
            }
        }
        $start = substr((string) ($row['date'] ?? ''), 0, 10);
        $depart = substr((string) ($row['depart'] ?? ''), 0, 10);
        if ($start === '' || $start > $day) {
            return false;
        }

        return $depart === '' || $depart >= $day;
    }

    private static function closedInWindow(array $row, int $fromMs, int $toMs): bool
    {
        $status = (string) ($row['statusChambre'] ?? $row['statut'] ?? '');
        $closed = ! empty($row['closed']) || $status === 'terminee' || empty($row['active']) && $status !== 'occupee' && $status !== 'reservee';
        if (! $closed && $status !== 'terminee') {
            $stamp = self::stampMs($row['closedAt'] ?? 0);

            return $stamp >= $fromMs && $stamp < $toMs;
        }
        $stamp = self::stampMs($row['closedAt'] ?? 0);
        if ($stamp > 0) {
            return $stamp >= $fromMs && $stamp < $toMs;
        }

        return $status === 'terminee' && self::stayTouchesWindow($row, $fromMs, $toMs, substr((string) ($row['date'] ?? ''), 0, 10));
    }

    /** @param  list<string>  $keys */
    private static function datedInWindow(array $row, array $keys, int $fromMs, int $toMs, string $day): bool
    {
        foreach ($keys as $key) {
            $value = (string) ($row[$key] ?? '');
            if (substr($value, 0, 10) === $day) {
                return true;
            }
            $stamp = self::stampMs($row[$key] ?? 0);
            if ($stamp >= $fromMs && $stamp < $toMs) {
                return true;
            }
        }

        return false;
    }

    private static function stampMs(mixed $value): int
    {
        $stamp = (int) $value;
        if ($stamp > 0 && $stamp < 20000000000) {
            $stamp *= 1000;
        }

        return $stamp;
    }

    /**
     * @param  list<array<string, mixed>>  $log
     * @param  array<string, mixed>  $resas
     * @return list<array<string, mixed>>
     */
    private static function stayRecords(array $log, array $resas): array
    {
        $out = [];
        $seen = [];
        foreach ($resas as $num => $resa) {
            if (! is_array($resa)) {
                continue;
            }
            $resa['num'] = (string) ($resa['num'] ?? $num);
            $key = (string) ($resa['uid'] ?? $resa['ref'] ?? $resa['id'] ?? $resa['num']);
            $out[] = $resa;
            if ($key !== '') {
                $seen[$key] = true;
            }
        }
        foreach ($log as $row) {
            if (! is_array($row)) {
                continue;
            }
            $key = (string) ($row['uid'] ?? $row['ref'] ?? $row['id'] ?? '');
            if ($key !== '' && isset($seen[$key])) {
                continue;
            }
            $out[] = $row;
            if ($key !== '') {
                $seen[$key] = true;
            }
        }

        return $out;
    }

    /** @return list<array<string, mixed>> */
    private static function rows(mixed $raw): array
    {
        if (is_object($raw)) {
            $raw = (array) $raw;
        }
        if (! is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $row) {
            $row = (array) $row;
            if ($row === [] || ! empty($row['_deleted'])) {
                continue;
            }
            $out[] = $row;
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private static function asMap(mixed $raw): array
    {
        if (is_object($raw)) {
            $raw = (array) $raw;
        }

        return is_array($raw) ? $raw : [];
    }

    private static function retryEmails(): void
    {
        foreach (self::index() as $row) {
            if (empty($row['emailed'])) {
                self::sendOne((string) ($row['id'] ?? ''));
            }
        }
    }

    private static function sendOne(string $id): void
    {
        $path = self::pdfPath($id);
        $email = self::directionEmail();
        if ($path === null || $email === '' || ! HotelMailConfig::ready()) {
            return;
        }
        HotelMailConfig::apply();
        $row = null;
        foreach (self::list() as $item) {
            if ((string) ($item['id'] ?? '') === $id) {
                $row = $item;
                break;
            }
        }
        if ($row === null) {
            return;
        }
        try {
            Mail::to($email)->send(new DirectionStayArchiveMail(
                (string) $row['title'],
                (string) $row['period'],
                $path,
                'Archive-journalier-'.$id.'.pdf',
            ));
        } catch (\Throwable) {
            return;
        }
        $index = self::index();
        foreach ($index as $i => $item) {
            if ((string) ($item['id'] ?? '') === $id) {
                $index[$i]['emailed'] = true;
                $index[$i]['emailed_at'] = HotelExercice::clock()->toIso8601String();
            }
        }
        self::writeIndex($index);
    }

    private static function directionEmail(): string
    {
        $keys = (array) ((HotelState::load()['keys'] ?? []) ?: []);
        $hotel = (array) ($keys['aj_cfg_hotel'] ?? []);
        $email = trim((string) ($hotel['email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $email;
        }
        $user = HotelUser::query()
            ->where('profil', 'Direction')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->orderBy('code')
            ->first();

        return trim((string) ($user->email ?? ''));
    }

    /** @return list<array<string, mixed>> */
    private static function index(): array
    {
        if (! File::exists(self::indexPath())) {
            return [];
        }
        $data = json_decode(File::get(self::indexPath()), true);

        return is_array($data) ? array_values($data) : [];
    }

    /** @param  list<array<string, mixed>>  $rows */
    private static function writeIndex(array $rows): void
    {
        File::ensureDirectoryExists(self::dir());
        File::put(self::indexPath(), json_encode(array_values($rows), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private static function frDate(string $value): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $m)) {
            return $m[3].'/'.$m[2].'/'.$m[1];
        }

        return $value;
    }

    private static function money(float $value): string
    {
        return number_format($value, 2, ',', ' ');
    }
}
