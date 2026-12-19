<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class HotelAppreciations
{
    public static function path(): string
    {
        return storage_path('app/hotel_appreciations.json');
    }

    public static function load(): array
    {
        $path = self::path();
        if (! File::exists($path)) {
            $empty = self::empty();
            $empty['comments'] = self::seedVisitorMessages();
            self::write($empty);

            return $empty;
        }

        $data = json_decode(File::get($path), true);
        $store = [
            'rooms' => is_array($data['rooms'] ?? null) ? $data['rooms'] : [],
            'comments' => is_array($data['comments'] ?? null) ? array_values($data['comments']) : [],
            'updated_at' => $data['updated_at'] ?? null,
        ];

        return self::ensureSeeded($store);
    }

    public static function publicPayload(): array
    {
        $store = self::load();
        $counts = [];
        foreach ($store['rooms'] as $num => $row) {
            $counts[(string) $num] = max(0, (int) ($row['count'] ?? 0));
        }

        return [
            'rooms' => $counts,
            'comments' => self::visitorMessages($store['comments']),
        ];
    }

    public static function adminPayload(): array
    {
        $store = self::load();
        $titles = [];
        foreach (HotelState::publicRooms() as $room) {
            $titles[(string) $room['num']] = (string) ($room['title'] ?? ('Chambre '.$room['num']));
        }

        $ranking = [];
        foreach ($titles as $num => $title) {
            $ranking[] = [
                'num' => $num,
                'title' => $title,
                'count' => max(0, (int) ($store['rooms'][$num]['count'] ?? 0)),
            ];
        }
        usort($ranking, static function (array $a, array $b): int {
            $byCount = $b['count'] <=> $a['count'];

            return $byCount !== 0 ? $byCount : strnatcasecmp($a['num'], $b['num']);
        });

        return [
            'ranking' => $ranking,
            'total' => array_sum(array_column($ranking, 'count')),
            'comments' => array_slice(self::visitorMessages($store['comments']), 0, 30),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $comments
     * @return list<array<string, mixed>>
     */
    public static function visitorMessages(array $comments): array
    {
        $allowed = ['whatsapp', 'instagram', 'sms'];
        $out = [];
        foreach ($comments as $comment) {
            if (! is_array($comment)) {
                continue;
            }
            $channel = strtolower((string) ($comment['channel'] ?? ''));
            if (! in_array($channel, $allowed, true)) {
                continue;
            }
            $out[] = $comment;
        }

        return array_reverse($out);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function seedVisitorMessages(): array
    {
        $rows = [
            ['whatsapp', 'fr', 'Salma B.', 'Bonjour, la suite était impeccable et l’accueil très chaleureux. Merci à toute l’équipe.'],
            ['instagram', 'fr', 'Yassine M.', 'Chambre lumineuse, literie parfaite, nuit calme. On reviendra avec plaisir.'],
            ['sms', 'fr', 'Nadia R.', 'Séjour très agréable. Personnel attentionné, petit-déjeuner délicieux.'],
            ['whatsapp', 'ary', 'يوسف', 'السلام عليكم، الأوتيل نقي بزاف والاستقبال زوين. شكرا على الخدمة.'],
            ['instagram', 'ary', 'مريم', 'الشومبرة كانت زوينة والخدمة محترمة. غادي نرجعو إن شاء الله.'],
            ['sms', 'ary', 'حسن', 'الليلة دازت مزيان، الفرشة مريحة والناس ديال الاستقبال طيبين.'],
            ['whatsapp', 'en', 'Emma L.', 'Hello, the suite was spotless and the welcome was warm. Thank you so much.'],
            ['instagram', 'en', 'James K.', 'Beautiful room, quiet night, lovely staff. Highly recommended.'],
            ['sms', 'en', 'Olivia P.', 'Great stay. Comfortable bed and kind reception. We will come back.'],
            ['whatsapp', 'es', 'Lucía G.', 'Hola, la suite estaba impecable y el recibimiento fue muy amable. Gracias.'],
            ['instagram', 'es', 'Mateo R.', 'Habitación luminosa, cama perfecta y personal atento. Volveremos.'],
            ['sms', 'es', 'Carmen V.', 'Estancia muy agradable. Todo limpio y el equipo muy cercano.'],
        ];

        $messages = [];
        foreach ($rows as $i => $row) {
            $messages[] = [
                'id' => 'seed-'.$row[0].'-'.$row[1].'-'.$i,
                'nom' => $row[2],
                'text' => $row[3],
                'channel' => $row[0],
                'lang' => $row[1],
                'num' => '',
                'seed' => true,
                'at' => now()->subDays(12 - $i)->toIso8601String(),
            ];
        }

        return $messages;
    }

    public static function visitorLiked(string $num, string $visitor): bool
    {
        $hash = self::hashVisitor($visitor);
        $voters = self::load()['rooms'][$num]['voters'] ?? [];

        return is_array($voters) && in_array($hash, $voters, true);
    }

    public static function toggle(string $num, string $visitor): array
    {
        return self::withLock(function (array $store) use ($num, $visitor) {
            $hash = self::hashVisitor($visitor);
            $row = is_array($store['rooms'][$num] ?? null) ? $store['rooms'][$num] : ['count' => 0, 'voters' => []];
            $voters = is_array($row['voters'] ?? null) ? array_values($row['voters']) : [];
            $liked = in_array($hash, $voters, true);

            if ($liked) {
                $voters = array_values(array_filter($voters, fn ($v) => $v !== $hash));
                $count = max(0, (int) ($row['count'] ?? 0) - 1);
                $liked = false;
            } else {
                $voters[] = $hash;
                if (count($voters) > 2000) {
                    $voters = array_slice($voters, -2000);
                }
                $count = (int) ($row['count'] ?? 0) + 1;
                $liked = true;
            }

            $store['rooms'][$num] = [
                'count' => $count,
                'voters' => $voters,
            ];
            self::write($store);

            return [
                'num' => $num,
                'liked' => $liked,
                'count' => $count,
            ];
        });
    }

    public static function addComment(array $data): array
    {
        return self::withLock(function (array $store) use ($data) {
            $item = [
                'id' => (string) Str::uuid(),
                'nom' => (string) ($data['nom'] ?? ''),
                'text' => (string) ($data['text'] ?? ''),
                'channel' => (string) ($data['channel'] ?? 'site'),
                'num' => (string) ($data['num'] ?? ''),
                'at' => now()->toIso8601String(),
            ];
            $store['comments'][] = $item;
            if (count($store['comments']) > 200) {
                $store['comments'] = array_slice($store['comments'], -200);
            }
            self::write($store);

            return $item;
        });
    }

    public static function hashVisitor(string $visitor): string
    {
        return hash_hmac('sha256', $visitor, (string) config('app.key'));
    }

    private static function empty(): array
    {
        return [
            'rooms' => [],
            'comments' => [],
            'updated_at' => null,
        ];
    }

    private static function ensureSeeded(array $store): array
    {
        foreach ($store['comments'] as $comment) {
            if (! empty($comment['seed'])) {
                return $store;
            }
        }

        $store['comments'] = array_merge(self::seedVisitorMessages(), $store['comments']);
        self::write($store);

        return $store;
    }

    private static function withLock(callable $callback): mixed
    {
        File::ensureDirectoryExists(dirname(self::path()));
        $lock = @fopen(self::path().'.lock', 'c');
        if ($lock) {
            @flock($lock, LOCK_EX);
        }

        try {
            return $callback(self::load());
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        }
    }

    private static function write(array $store): void
    {
        $payload = [
            'rooms' => $store['rooms'] ?? [],
            'comments' => array_values($store['comments'] ?? []),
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
}
