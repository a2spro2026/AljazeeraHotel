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
        usort($rows, fn ($a, $b) => strcmp((string) ($b['id'] ?? ''), (string) ($a['id'] ?? '')));

        return array_map(function (array $row) {
            return [
                'id' => (string) ($row['id'] ?? ''),
                'title' => (string) ($row['title'] ?? ''),
                'date' => (string) ($row['date'] ?? ''),
                'period' => (string) ($row['period'] ?? ''),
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
            self::createWindow($end);
        }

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

    private static function createWindow(Carbon $end): void
    {
        $start = $end->copy()->subDay();
        $id = $end->toDateString();
        $title = 'Archive séjours '.$start->format('d/m/Y');
        $period = $start->format('d/m/Y H:i').' au '.$end->format('d/m/Y H:i');
        File::ensureDirectoryExists(self::dir());
        $pdf = self::buildPdf($start, $end, $title, $period);
        File::put(self::dir().'/'.$id.'.pdf', $pdf);

        $index = array_values(array_filter(self::index(), fn ($row) => (string) ($row['id'] ?? '') !== $id));
        $index[] = [
            'id' => $id,
            'title' => $title,
            'date' => $end->format('d/m/Y'),
            'period' => $period,
            'created_at' => HotelExercice::clock()->toIso8601String(),
            'emailed' => false,
            'style' => 2,
        ];
        self::writeIndex($index);
        self::sendOne($id);
    }

    private static function buildPdf(Carbon $start, Carbon $end, string $title, string $period): string
    {
        $data = self::collect($start, $end);
        $pdf = new SimplePdf;
        $pdf->brand('AL JAZEERA HOTEL', $title, 'Période : '.$period.'  |  Heure de l’hôtel');
        $pdf->addPage();

        $stayHead = ['Réf', 'Ch', 'Client', 'Arrivée', 'Départ', 'Montant', 'Payé', 'Solde'];
        $stayW = [78, 42, 250, 78, 78, 86, 86, 87];
        $stayA = ['left', 'left', 'left', 'left', 'left', 'right', 'right', 'right'];

        $pdf->section('1. Réservations soldées');
        $pdf->table($stayHead, $data['soldes'], $stayW, $stayA);
        $pdf->section('Réservations non soldées');
        $pdf->table($stayHead, $data['nonsoldes'], $stayW, $stayA);

        $pdf->section('2. Bons d’achat fournisseurs');
        $pdf->table(
            ['Date', 'N°', 'Fournisseur', 'Total', 'Payé', 'Solde'],
            $data['bons'],
            [90, 80, 355, 86, 87, 87],
            ['left', 'left', 'left', 'right', 'right', 'right']
        );

        $pdf->section('3. Pointage du personnel');
        $pdf->table(
            ['Nom', 'Statut', 'Arrivée', 'Départ'],
            $data['pointage'],
            [360, 145, 140, 140]
        );

        $pdf->section('4. Recettes restaurant');
        $pdf->table(
            ['Date', 'N°', 'Montant'],
            $data['recettes'],
            [180, 180, 160],
            ['left', 'left', 'right']
        );
        $pdf->total('Total recettes : '.$data['recettesTotal']);

        return $pdf->output();
    }

    /** @return array{soldes: list<list<string>>, nonsoldes: list<list<string>>, bons: list<list<string>>, pointage: list<list<string>>, recettes: list<list<string>>, recettesTotal: string} */
    private static function collect(Carbon $start, Carbon $end): array
    {
        $fromMs = $start->getTimestamp() * 1000;
        $toMs = $end->getTimestamp() * 1000;
        $day = $start->toDateString();

        $payload = HotelReservations::load();
        $log = is_array($payload['log'] ?? null) ? $payload['log'] : [];
        $soldes = [];
        $nonsoldes = [];
        $seen = [];
        foreach ($log as $row) {
            if (! is_array($row) || empty($row['validated'])) {
                continue;
            }
            $status = (string) ($row['statusChambre'] ?? $row['statut'] ?? '');
            if (in_array($status, ['annulee', 'reservee'], true) || ! empty($row['cancelled'])) {
                continue;
            }
            if (! self::stayInWindow($row, $fromMs, $toMs, $day)) {
                continue;
            }
            $key = (string) ($row['uid'] ?? $row['ref'] ?? $row['id'] ?? '');
            if ($key !== '' && isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $montant = round((float) ($row['montant'] ?? $row['total'] ?? 0), 2);
            $paye = round((float) ($row['paye'] ?? $row['mnt'] ?? 0), 2);
            $solde = round((float) ($row['solde'] ?? ($montant - $paye)), 2);
            $line = [
                (string) ($row['ref'] ?? $row['id'] ?? ''),
                (string) ($row['num'] ?? ''),
                (string) ($row['nom'] ?? ''),
                self::frDate((string) ($row['date'] ?? '')),
                self::frDate((string) ($row['depart'] ?? '')),
                self::money($montant),
                self::money($paye),
                self::money($solde),
            ];
            if ($solde <= 0.009 && $paye > 0.009) {
                $soldes[] = $line;
            } else {
                $nonsoldes[] = $line;
            }
        }

        $state = (array) ((HotelState::load()['keys'] ?? []) ?: []);
        $bons = [];
        foreach ((array) ($state['aj_bons'] ?? []) as $bon) {
            $bon = (array) $bon;
            if ($bon === [] || ! empty($bon['_deleted'])) {
                continue;
            }
            if (substr((string) ($bon['date'] ?? ''), 0, 10) !== $day) {
                continue;
            }
            $total = round((float) ($bon['total'] ?? 0), 2);
            $bons[] = [
                self::frDate((string) ($bon['date'] ?? '')),
                (string) ($bon['num'] ?? $bon['id'] ?? ''),
                (string) ($bon['frnsNom'] ?? ''),
                self::money($total),
                '',
                '',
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

        $recettes = [];
        $recettesTotal = 0.0;
        foreach ((array) ($state['aj_restau_recettes'] ?? []) as $recette) {
            $recette = (array) $recette;
            if ($recette === [] || ! empty($recette['_deleted'])) {
                continue;
            }
            if (substr((string) ($recette['date'] ?? ''), 0, 10) !== $day) {
                continue;
            }
            $montant = round((float) ($recette['montant'] ?? 0), 2);
            $recettesTotal += $montant;
            $recettes[] = [
                self::frDate((string) ($recette['date'] ?? '')),
                (string) ($recette['num'] ?? $recette['id'] ?? ''),
                self::money($montant),
            ];
        }

        return [
            'soldes' => $soldes,
            'nonsoldes' => $nonsoldes,
            'bons' => $bons,
            'pointage' => $pointage,
            'recettes' => $recettes,
            'recettesTotal' => self::money($recettesTotal),
        ];
    }

    private static function stayInWindow(array $row, int $fromMs, int $toMs, string $day): bool
    {
        foreach (['closedAt', 'at', 'updatedAt'] as $key) {
            $stamp = (int) ($row[$key] ?? 0);
            if ($stamp > 0 && $stamp < 20000000000) {
                $stamp *= 1000;
            }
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
        foreach (self::index() as $item) {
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
                'Archive-sejours-'.$id.'.pdf',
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
