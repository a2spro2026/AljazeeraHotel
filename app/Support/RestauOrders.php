<?php

namespace App\Support;

use App\Models\RestauOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Commandes passées depuis l'application Restau-Aljazeera (table restau_orders). */
class RestauOrders
{
    public const STATUSES = ['nouvelle', 'en_preparation', 'prete', 'servie', 'annulee'];

    public const MODES = ['sur_place' => 'Sur place', 'chambre' => 'Chambre', 'emporter' => 'À emporter'];

    public static function telKey(string $tel): string
    {
        return substr(preg_replace('/\D+/', '', $tel), -9);
    }

    public static function toArray(RestauOrder $o): array
    {
        return [
            'id' => $o->uuid,
            'num' => $o->num,
            'at' => $o->ordered_at?->toIso8601String(),
            'status' => $o->status,
            'read' => $o->is_read,
            'archived' => $o->archived,
            'optin' => $o->optin,
            'client' => [
                'nom' => $o->client_nom,
                'tel' => $o->client_tel,
                'mode' => $o->mode,
                'mode_label' => self::MODES[$o->mode] ?? $o->mode,
                'lieu' => (string) $o->lieu,
                'note' => (string) $o->note,
            ],
            'items' => $o->items ?? [],
            'total' => $o->total,
            'updated_by' => $o->updated_by === null ? null : DeveloperMask::name($o->updated_by),
        ];
    }

    /** Commandes de la cloche (non archivées), de la plus récente à la plus ancienne. */
    public static function all(): array
    {
        return RestauOrder::where('archived', false)
            ->orderByDesc('ordered_at')->orderByDesc('id')
            ->limit(200)->get()
            ->map(fn ($o) => self::toArray($o))->all();
    }

    public static function unreadCount(): int
    {
        return RestauOrder::where('archived', false)->where('is_read', false)->count();
    }

    /**
     * @param  array{nom:string, tel:string, mode:string, lieu?:?string, note?:?string, optin?:bool}  $client
     * @param  array<int, array{id:string, qty:int}>  $lines
     */
    public static function add(array $client, array $lines): ?array
    {
        $plats = RestauCarte::orderable();
        $items = [];
        foreach ($lines as $line) {
            $id = (string) $line['id'];
            $qty = (int) $line['qty'];
            if (! isset($plats[$id]) || $qty < 1) {
                continue;
            }
            if (isset($items[$id])) {
                $items[$id]['qty'] = min(20, $items[$id]['qty'] + $qty);
            } else {
                $items[$id] = ['id' => $id, 'nom' => $plats[$id]['nom'], 'prix' => $plats[$id]['prix'], 'qty' => min(20, $qty)];
            }
        }
        if (! $items) {
            return null;
        }
        $total = 0.0;
        foreach ($items as &$row) {
            $row['total'] = round($row['prix'] * $row['qty'], 2);
            $total += $row['total'];
        }
        unset($row);

        $order = DB::transaction(function () use ($client, $items, $total) {
            $o = RestauOrder::create([
                'uuid' => (string) Str::uuid(),
                'status' => 'nouvelle',
                'is_read' => false,
                'client_nom' => $client['nom'],
                'client_tel' => $client['tel'],
                'tel_key' => self::telKey($client['tel']),
                'mode' => $client['mode'],
                'lieu' => (string) ($client['lieu'] ?? ''),
                'note' => (string) ($client['note'] ?? ''),
                'optin' => (bool) ($client['optin'] ?? false),
                'items' => array_values($items),
                'total' => round($total, 2),
                'ordered_at' => now(),
            ]);
            $o->num = 'CMD-'.str_pad((string) $o->id, 4, '0', STR_PAD_LEFT);
            $o->save();

            return $o;
        });

        return self::toArray($order);
    }

    public static function markRead(?array $ids): void
    {
        $q = RestauOrder::where('is_read', false);
        if ($ids !== null) {
            $q->whereIn('uuid', $ids);
        }
        $q->update(['is_read' => true]);
    }

    public static function setStatus(string $id, string $status, string $by): ?array
    {
        $o = RestauOrder::where('uuid', $id)->first();
        if (! $o) {
            return null;
        }
        $o->update(['status' => $status, 'is_read' => true, 'updated_by' => DeveloperMask::name($by)]);

        return self::toArray($o);
    }

    /** Retire de la cloche ; la commande reste dans l'historique. */
    public static function remove(array $ids): void
    {
        RestauOrder::whereIn('uuid', $ids)->update(['archived' => true, 'is_read' => true]);
    }

    /** Historique complet filtrable (sous-menu Cmd App). */
    public static function history(array $f): array
    {
        $q = RestauOrder::query();
        if (! empty($f['from'])) {
            $q->where('ordered_at', '>=', Carbon::parse($f['from'])->startOfDay());
        }
        if (! empty($f['to'])) {
            $q->where('ordered_at', '<=', Carbon::parse($f['to'])->endOfDay());
        }
        if (! empty($f['status'])) {
            $q->where('status', $f['status']);
        }
        if (! empty($f['mode'])) {
            $q->where('mode', $f['mode']);
        }
        if (! empty($f['q'])) {
            $s = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($f['q'])).'%';
            $q->where(fn ($w) => $w->where('client_nom', 'like', $s)->orWhere('client_tel', 'like', $s)->orWhere('num', 'like', $s));
        }
        $rows = $q->orderByDesc('ordered_at')->orderByDesc('id')->limit(2000)->get();

        $served = $rows->where('status', 'servie');
        $valid = $rows->where('status', '!=', 'annulee');

        return [
            'items' => $rows->map(fn ($o) => self::toArray($o))->values()->all(),
            'kpis' => [
                'count' => $rows->count(),
                'ca' => round((float) $served->sum('total'), 2),
                'encours' => round((float) $rows->whereIn('status', ['nouvelle', 'en_preparation', 'prete'])->sum('total'), 2),
                'panier' => $valid->count() ? round((float) $valid->avg('total'), 2) : 0,
                'annulation' => $rows->count() ? round($rows->where('status', 'annulee')->count() * 100 / $rows->count(), 1) : 0,
                'clients' => $rows->pluck('tel_key')->unique()->count(),
            ],
        ];
    }

    /** Fichier clients construit à partir des commandes. */
    public static function clients(): array
    {
        $rows = RestauOrder::orderBy('ordered_at')->get();
        $out = [];
        foreach ($rows->groupBy('tel_key') as $key => $list) {
            $last = $list->last();
            $valid = $list->where('status', '!=', 'annulee');
            $plats = [];
            foreach ($valid as $o) {
                foreach ((array) $o->items as $it) {
                    $n = (string) ($it['nom'] ?? '');
                    $plats[$n] = ($plats[$n] ?? 0) + (int) ($it['qty'] ?? 1);
                }
            }
            arsort($plats);
            $out[] = [
                'key' => (string) $key,
                'nom' => $last->client_nom,
                'tel' => $last->client_tel,
                'orders' => $valid->count(),
                'spent' => round((float) $list->where('status', 'servie')->sum('total'), 2),
                'first_at' => $list->first()->ordered_at?->toIso8601String(),
                'last_at' => $last->ordered_at?->toIso8601String(),
                'optin' => (bool) $last->optin,
                'hotel' => $list->contains('mode', 'chambre'),
                'favoris' => array_slice(array_keys($plats), 0, 3),
            ];
        }
        usort($out, fn ($a, $b) => strcmp((string) $b['last_at'], (string) $a['last_at']));

        return $out;
    }

    public static function optout(string $key): int
    {
        return RestauOrder::where('tel_key', $key)->update(['optin' => false]);
    }

    /** Analyse annuelle : mois, modes, plats, heures, clients, part de la recette. */
    public static function stats(int $year): array
    {
        $months = fn () => array_fill(0, 12, ['count' => 0, 'ca' => 0.0, 'annulees' => 0]);
        $cur = $months();
        $prev = $months();
        $modes = array_fill_keys(array_keys(self::MODES), 0);
        $plats = [];
        $heat = array_fill(0, 7, array_fill(0, 24, 0));
        $firstSeen = RestauOrder::where('status', '!=', 'annulee')
            ->select('tel_key', DB::raw('MIN(ordered_at) as first_at'))
            ->groupBy('tel_key')->pluck('first_at', 'tel_key');
        $newClients = 0;
        $returning = [];
        $yearOrders = [];
        $hotel = 0;
        $external = 0;

        $rows = RestauOrder::whereBetween('ordered_at', [
            Carbon::create($year - 1, 1, 1)->startOfDay(),
            Carbon::create($year, 12, 31)->endOfDay(),
        ])->get();

        foreach ($rows as $o) {
            $at = $o->ordered_at;
            $m = $at->month - 1;
            $served = $o->status === 'servie' ? (float) $o->total : 0.0;
            $cancelled = $o->status === 'annulee' ? 1 : 0;
            if ($at->year === $year) {
                $cur[$m]['count']++;
                $cur[$m]['ca'] += $served;
                $cur[$m]['annulees'] += $cancelled;
            } else {
                $prev[$m]['count']++;
                $prev[$m]['ca'] += $served;
            }
            if ($at->year !== $year || $o->status === 'annulee') {
                continue;
            }
            $modes[$o->mode] = ($modes[$o->mode] ?? 0) + 1;
            $o->mode === 'chambre' ? $hotel++ : $external++;
            $heat[($at->dayOfWeekIso - 1)][$at->hour]++;
            foreach ((array) $o->items as $it) {
                $n = (string) ($it['nom'] ?? '');
                $plats[$n] = ($plats[$n] ?? 0) + (int) ($it['qty'] ?? 1);
            }
            $yearOrders[$o->tel_key] = ($yearOrders[$o->tel_key] ?? 0) + 1;
        }
        foreach ($yearOrders as $key => $n) {
            $first = isset($firstSeen[$key]) ? Carbon::parse($firstSeen[$key]) : null;
            if ($first && $first->year === $year) {
                $newClients++;
            }
            if ($n >= 2 || ($first && $first->year < $year)) {
                $returning[$key] = true;
            }
        }
        arsort($plats);
        $top = [];
        foreach (array_slice($plats, 0, 10, true) as $n => $q) {
            $top[] = ['nom' => $n, 'qty' => $q];
        }

        $count = array_sum(array_column($cur, 'count'));
        $ca = round(array_sum(array_column($cur, 'ca')), 2);
        $annulees = array_sum(array_column($cur, 'annulees'));
        $valid = $count - $annulees;
        $recette = self::recetteTotal($year);
        $years = RestauOrder::selectRaw('MIN(ordered_at) as a, MAX(ordered_at) as b')->first();

        return [
            'year' => $year,
            'years' => [
                'min' => $years?->a ? Carbon::parse($years->a)->year : $year,
                'max' => max($year, $years?->b ? Carbon::parse($years->b)->year : $year),
            ],
            'months' => array_map(fn ($r) => ['count' => $r['count'], 'ca' => round($r['ca'], 2), 'annulees' => $r['annulees']], $cur),
            'prev' => array_map(fn ($r) => ['count' => $r['count'], 'ca' => round($r['ca'], 2)], $prev),
            'modes' => $modes,
            'top' => $top,
            'heat' => $heat,
            'kpis' => [
                'count' => $count,
                'ca' => $ca,
                'panier' => $valid > 0 ? round((float) $rows->filter(fn ($o) => $o->ordered_at->year === $year && $o->status !== 'annulee')->avg('total'), 2) : 0,
                'annulation' => $count ? round($annulees * 100 / $count, 1) : 0,
                'nouveaux' => $newClients,
                'fideles' => count($returning),
                'hotel' => $hotel,
                'exterieurs' => $external,
                'recette' => $recette,
                'part_recette' => $recette > 0 ? round($ca * 100 / $recette, 1) : null,
            ],
        ];
    }

    /** Total des reçus saisis dans Restau › Recette pour l'année. */
    private static function recetteTotal(int $year): float
    {
        $keys = (array) (HotelState::load()['keys'] ?? []);
        $rows = (array) ($keys['aj_restau_recettes'] ?? []);
        $sum = 0.0;
        foreach ($rows as $r) {
            $r = (array) $r;
            if (! empty($r['_deleted'])) {
                continue;
            }
            $d = (string) ($r['date'] ?? '');
            $y = preg_match('/^(\d{4})-/', $d, $m) ? (int) $m[1] : (preg_match('#/(\d{4})$#', $d, $m) ? (int) $m[1] : 0);
            if ($y === $year) {
                $sum += (float) ($r['montant'] ?? 0);
            }
        }

        return round($sum, 2);
    }
}
