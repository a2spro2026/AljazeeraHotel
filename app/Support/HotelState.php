<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

class HotelState
{
    public const ALLOWED_KEYS = [
        'aj_ch_catalog',
        'aj_ch_floors',
        'aj_cfg_carousel',
        'aj_cfg_hotel',
        'aj_ch_contenu',
        'aj_origines',
        'aj_bc_meta',
        'aj_bp_meta',
        'aj_frns',
        'aj_bons',
        'aj_regls',
        'aj_fact_clt',
        'aj_stock_mv',
        'aj_stock_etat',
        'aj_etat_cmd',
        'aj_pers',
        'aj_ch_hist',
        'aj_ch_status_log',
        'aj_restau_plats',
        'aj_restau_recettes',
        'aj_mon_suivi',
        'aj_mon_partenaire',
        'aj_mon_avances',
    ];

    public const PUBLIC_KEYS = [
        'aj_ch_catalog',
        'aj_ch_floors',
        'aj_cfg_carousel',
    ];

    public static function path(): string
    {
        return storage_path('app/hotel_state.json');
    }

    public static function backupDir(): string
    {
        return storage_path('app/backups');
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
        $dest = $dir.DIRECTORY_SEPARATOR."hotel_state_{$stamp}.json";
        if (! File::exists($dest)) {
            File::copy($path, $dest);
        }
        $files = glob($dir.DIRECTORY_SEPARATOR.'hotel_state_*.json') ?: [];
        rsort($files);
        foreach (array_slice($files, 50) as $old) {
            @unlink($old);
        }
    }

    public static function load(): array
    {
        $path = self::path();
        if (! File::exists($path)) {
            return [
                'keys' => new \stdClass,
                'timestamps' => new \stdClass,
                'updated_at' => null,
            ];
        }

        $data = json_decode(DeveloperMask::scrubJson(File::get($path)), true) ?: [];
        $rawKeys = is_array($data['keys'] ?? null) ? $data['keys'] : [];
        $rawTs = is_array($data['timestamps'] ?? null) ? $data['timestamps'] : [];

        $keys = [];
        foreach (self::ALLOWED_KEYS as $k) {
            if (array_key_exists($k, $rawKeys) && $rawKeys[$k] !== null) {
                $keys[$k] = $rawKeys[$k];
            }
        }

        $timestamps = [];
        foreach ($keys as $k => $_) {
            if (isset($rawTs[$k])) {
                $timestamps[$k] = (int) $rawTs[$k];
            }
        }

        return [
            'keys' => $keys === [] ? new \stdClass : (object) $keys,
            'timestamps' => $timestamps === [] ? new \stdClass : (object) $timestamps,
            'updated_at' => $data['updated_at'] ?? null,
        ];
    }

    public static function publicCatalog(): array
    {
        $loaded = self::load();
        $keys = (array) $loaded['keys'];
        $out = [];
        foreach (self::PUBLIC_KEYS as $k) {
            if (array_key_exists($k, $keys)) {
                $out[$k] = $keys[$k];
            }
        }

        return $out;
    }

    /**
     * Chambres publiques : catalogue réel de l'hôtel, photos et prix du système.
     * L'ancien catalogue de démonstration ne sert que si aucune chambre réelle n'existe.
     *
     * @return list<array<string, mixed>>
     */
    public static function publicRooms(): array
    {
        $catalog = self::slimCatalog(self::publicCatalog()['aj_ch_catalog'] ?? []);
        $rooms = [];
        foreach ($catalog as $num => $room) {
            if (! is_array($room) || ! empty($room['_deleted'])) {
                continue;
            }
            $rooms[] = self::normalizePublicRoom((string) $num, $room);
        }

        if ($rooms === []) {
            foreach (config('hotel_rooms.rooms', []) as $room) {
                if (! is_array($room) || empty($room['num'])) {
                    continue;
                }
                $rooms[] = self::normalizePublicRoom((string) $room['num'], $room);
            }
        }

        usort($rooms, static function (array $a, array $b): int {
            $floor = ((int) ($a['floor'] ?? 0)) <=> ((int) ($b['floor'] ?? 0));
            if ($floor !== 0) {
                return $floor;
            }

            return strnatcasecmp((string) ($a['num'] ?? ''), (string) ($b['num'] ?? ''));
        });

        return $rooms;
    }

    /**
     * @param  array<string, mixed>  $room
     * @return array<string, mixed>
     */
    private static function normalizePublicRoom(string $num, array $room): array
    {
        $placeholder = '/images/rooms/default.svg';
        $imgs = [];
        if (! empty($room['imgs']) && is_array($room['imgs'])) {
            foreach ($room['imgs'] as $src) {
                $src = trim((string) $src);
                if ($src !== '' && ! str_ends_with($src, 'default.svg')) {
                    $imgs[] = $src;
                }
            }
        }
        $img = trim((string) ($room['img'] ?? ''));
        if ($img === '' || str_ends_with($img, 'default.svg')) {
            $img = $imgs[0] ?? $placeholder;
        }
        if ($img !== $placeholder && ! in_array($img, $imgs, true)) {
            array_unshift($imgs, $img);
        }
        if ($imgs === []) {
            $imgs = [$placeholder];
        }

        $type = (string) ($room['type'] ?? 'single');
        $guests = $room['guests'] ?? (str_contains($type, 'suite') || $type === 'double' ? 3 : 2);

        return [
            'num' => $num,
            'title' => trim((string) ($room['title'] ?? '')) ?: ('Chambre '.$num),
            'type' => $type,
            'floor' => (int) ($room['floor'] ?? 1) ?: 1,
            'price' => (float) ($room['price'] ?? 0),
            'desc' => (string) ($room['desc'] ?? ''),
            'longDesc' => (string) ($room['longDesc'] ?? $room['desc'] ?? ''),
            'img' => $img,
            'imgs' => array_values(array_unique($imgs)),
            'guests' => $guests,
            'size' => trim((string) ($room['size'] ?? '')) ?: '—',
            'view' => trim((string) ($room['view'] ?? '')) ?: 'Vue hôtel',
            'bed' => $room['bed'] ?? null,
            'photosCustom' => ! empty($room['photosCustom']),
        ];
    }

    /**
     * Catalogue navigateur : conserve la map {num: room}, force room.num,
     * et ignore seulement les base64 (les photos doivent être des URLs fichiers).
     */
    public static function slimCatalog(mixed $catalog): array
    {
        if (! is_array($catalog)) {
            return [];
        }
        $out = [];
        foreach ($catalog as $key => $room) {
            if (! is_array($room)) {
                continue;
            }
            $num = trim((string) ($room['num'] ?? $key));
            if ($num === '' || ! preg_match('/^[A-Za-z0-9_-]+$/', $num)) {
                continue;
            }
            /* Garder les tombstones : sinon une chambre démo du config peut réapparaître après reload. */
            if (! empty($room['_deleted'])) {
                $out[$num] = ['num' => $num, '_deleted' => true];

                continue;
            }
            $room['num'] = $num;
            $img = (string) ($room['img'] ?? '');
            if ($img !== '' && str_starts_with($img, 'data:')) {
                $room['img'] = '/images/rooms/default.svg';
            }
            if (! empty($room['imgs']) && is_array($room['imgs'])) {
                $room['imgs'] = array_values(array_filter(
                    $room['imgs'],
                    static fn ($u) => is_string($u) && $u !== '' && ! str_starts_with($u, 'data:')
                ));
            }
            if (($room['img'] ?? '') === '/images/rooms/default.svg' && ! empty($room['imgs'][0])) {
                $room['img'] = $room['imgs'][0];
            }
            $out[$num] = $room;
        }

        return $out;
    }

    public static function loadForClient(): array
    {
        $loaded = self::load();
        $keys = (array) ($loaded['keys'] ?? []);
        if (isset($keys['aj_ch_catalog'])) {
            $keys['aj_ch_catalog'] = self::slimCatalog($keys['aj_ch_catalog']);
        }
        // Ne pas pousser bons/stock lourds dans le HTML initial
        unset($keys['aj_bons'], $keys['aj_regls'], $keys['aj_stock_mv'], $keys['aj_stock_etat'], $keys['aj_etat_cmd']);
        $loaded['keys'] = $keys === [] ? new \stdClass : (object) $keys;

        return $loaded;
    }

    /**
     * Convertit les photos data: en fichiers publics (sans toucher aux URLs déjà fichiers).
     * Dossier : public/images/rooms/uploads/
     */
    public static function materializeCatalogPhotos(array $catalog): array
    {
        $dir = public_path('images/rooms/uploads');
        File::ensureDirectoryExists($dir);
        $out = [];
        foreach ($catalog as $key => $room) {
            if (! is_array($room)) {
                continue;
            }
            $num = trim((string) ($room['num'] ?? $key));
            if ($num === '' || ! preg_match('/^[A-Za-z0-9_-]+$/', $num)) {
                $out[$key] = $room;
                continue;
            }
            $room['num'] = $num;
            $imgs = [];
            $rawList = [];
            if (! empty($room['imgs']) && is_array($room['imgs'])) {
                $rawList = $room['imgs'];
            } elseif (! empty($room['img'])) {
                $rawList = [$room['img']];
            }
            foreach ($rawList as $idx => $src) {
                if (! is_string($src) || $src === '') {
                    continue;
                }
                if (str_starts_with($src, 'data:image/')) {
                    $url = self::storeDataImage($src, $num, (int) $idx, $dir);
                    if ($url) {
                        $imgs[] = $url;
                    }
                    continue;
                }
                if (str_starts_with($src, 'data:')) {
                    continue;
                }
                $imgs[] = $src;
            }
            $imgs = array_values(array_unique($imgs));
            if ($imgs !== []) {
                $room['imgs'] = $imgs;
                $room['img'] = $imgs[0];
            } elseif (! empty($room['clearPhotos']) || ! empty($room['photosCustom'])) {
                $room['imgs'] = [];
                if (empty($room['img']) || str_starts_with((string) $room['img'], 'data:')) {
                    $room['img'] = '';
                }
            }
            $out[$num] = $room;
        }

        return $out;
    }

    private static function storeDataImage(string $dataUrl, string $num, int $idx, string $dir): ?string
    {
        if (! preg_match('#^data:image/(jpeg|jpg|png|webp|gif);base64,#i', $dataUrl, $m)) {
            return null;
        }
        $ext = strtolower($m[1]) === 'jpg' ? 'jpg' : strtolower($m[1]);
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }
        $bin = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
        if ($bin === false || strlen($bin) < 32 || strlen($bin) > 12 * 1024 * 1024) {
            return null;
        }
        $safeNum = preg_replace('/[^A-Za-z0-9_-]/', '', $num) ?: 'room';
        $name = 'room-'.$safeNum.'-'.substr(sha1($bin), 0, 10).($idx ? '-'.$idx : '').'.'.$ext;
        $path = $dir.DIRECTORY_SEPARATOR.$name;
        if (! File::exists($path)) {
            File::put($path, $bin);
        }

        return '/images/rooms/uploads/'.$name;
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

    private static function mergeStatusLog(array $existing, array $incoming): array
    {
        $byKey = [];
        foreach (array_merge($existing, $incoming) as $ev) {
            if (! is_array($ev) || empty($ev['num']) || empty($ev['to'])) {
                continue;
            }
            $k = ($ev['ts'] ?? ($ev['at'] ?? '')).'|'.($ev['num'] ?? '').'|'.($ev['to'] ?? '');
            $byKey[$k] = $ev;
        }
        $list = array_values($byKey);
        usort($list, fn ($a, $b) => ((int) ($a['ts'] ?? 0)) <=> ((int) ($b['ts'] ?? 0)));

        return count($list) > 2000 ? array_slice($list, -2000) : $list;
    }

    /** Fusionne des listes d'objets par id (frns, bons, regls, pers, hist…). */
    private static function mergeById(array $existing, array $incoming): array
    {
        $byId = [];
        foreach ($existing as $row) {
            if (! is_array($row)) {
                continue;
            }
            $id = (string) ($row['id'] ?? $row['uid'] ?? '');
            if ($id === '') {
                $id = 'x:'.md5(json_encode($row));
            }
            $byId[$id] = $row;
        }
        foreach ($incoming as $row) {
            if (! is_array($row)) {
                continue;
            }
            $id = (string) ($row['id'] ?? $row['uid'] ?? '');
            if ($id === '') {
                $id = 'x:'.md5(json_encode($row));
            }
            $byId[$id] = isset($byId[$id]) ? array_merge($byId[$id], $row) : $row;
        }

        return array_values($byId);
    }

    /** Fusionne des maps {clé: objet} sans perdre les clés absentes du patch. */
    private static function mergeAssocMaps(array $existing, array $incoming): array
    {
        $out = $existing;
        foreach ($incoming as $k => $v) {
            $key = (string) $k;
            if (is_array($v) && isset($out[$key]) && is_array($out[$key])) {
                $out[$key] = array_merge($out[$key], $v);
            } else {
                $out[$key] = $v;
            }
        }

        return $out;
    }

    public static function savePatch(array $patch): array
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
            $patch = DeveloperMask::scrub($patch);

            $keys = is_array($existing['keys'] ?? null) ? $existing['keys'] : [];
            $timestamps = is_array($existing['timestamps'] ?? null) ? $existing['timestamps'] : [];

            $changed = false;
            $nowMs = (int) round(microtime(true) * 1000);
            $listKeys = ['aj_frns', 'aj_bons', 'aj_regls', 'aj_fact_clt', 'aj_pers', 'aj_ch_hist', 'aj_stock_mv', 'aj_etat_cmd', 'aj_restau_plats', 'aj_restau_recettes', 'aj_mon_suivi', 'aj_mon_partenaire', 'aj_mon_avances'];
            $mapKeys = ['aj_bc_meta', 'aj_bp_meta', 'aj_stock_etat'];

            foreach (self::ALLOWED_KEYS as $k) {
                if (! array_key_exists($k, $patch)) {
                    continue;
                }
                $val = $patch[$k];
                if ($val === null) {
                    continue;
                }
                // Protection anti-écrasement : un client vide ne doit pas effacer un catalogue/journal existant
                if ($k === 'aj_ch_status_log' && is_array($val)) {
                    $prevLog = is_array($keys[$k] ?? null) ? $keys[$k] : [];
                    $val = self::mergeStatusLog($prevLog, $val);
                } elseif (in_array($k, ['aj_ch_catalog', 'aj_ch_floors', 'aj_cfg_carousel'], true)
                    && is_array($val) && $val === [] && ! empty($keys[$k])) {
                    continue;
                } elseif ($k === 'aj_ch_catalog' && is_array($val)) {
                    // data: → fichiers /images/rooms/uploads (sinon slimCatalog efface les photos)
                    $val = self::materializeCatalogPhotos($val);
                    if (! empty($keys[$k]) && is_array($keys[$k])) {
                        $prevByNum = [];
                        foreach ($keys[$k] as $pkey => $proom) {
                            if (! is_array($proom)) {
                                continue;
                            }
                            $pnum = trim((string) ($proom['num'] ?? $pkey));
                            if ($pnum !== '') {
                                $prevByNum[$pnum] = $proom;
                            }
                        }
                        // Anti-catastrophe : un patch qui réduit fortement le catalogue
                        // (ex. 18 → 1) est refusé sauf tombstones explicites _deleted.
                        $prevActive = 0;
                        foreach ($prevByNum as $proom) {
                            if (empty($proom['_deleted'])) {
                                $prevActive++;
                            }
                        }
                        $nextActive = 0;
                        $hasTombstone = false;
                        foreach ($val as $room) {
                            if (! is_array($room)) {
                                continue;
                            }
                            if (! empty($room['_deleted'])) {
                                $hasTombstone = true;
                                continue;
                            }
                            $nextActive++;
                        }
                        if ($prevActive >= 5 && $nextActive > 0 && $nextActive < (int) max(2, floor($prevActive * 0.4)) && ! $hasTombstone) {
                            continue;
                        }
                        foreach ($val as $i => $room) {
                            if (! is_array($room)) {
                                continue;
                            }
                            $num = trim((string) ($room['num'] ?? $i));
                            if ($num === '') {
                                continue;
                            }
                            $prev = $prevByNum[$num] ?? null;
                            if (! $prev) {
                                continue;
                            }
                            $clearPhotos = ! empty($room['clearPhotos'])
                                || (
                                    ! empty($room['photosCustom'])
                                    && empty($room['imgs'])
                                    && trim((string) ($room['img'] ?? '')) === ''
                                );
                            if ($clearPhotos) {
                                $val[$i]['img'] = '/images/rooms/default.svg';
                                $val[$i]['imgs'] = [];
                                $val[$i]['photosCustom'] = true;
                                unset($val[$i]['clearPhotos']);
                                continue;
                            }
                            $inImg = (string) ($room['img'] ?? '');
                            $prevImg = (string) ($prev['img'] ?? '');
                            // Ne restaurer l'ancienne photo que si le client n'a rien envoyé d'utile
                            // (pas de data: : déjà matérialisé ci-dessus)
                            if (($inImg === '' || str_contains($inImg, 'default.svg'))
                                && $prevImg !== '' && ! str_contains($prevImg, 'default.svg')
                                && empty($room['photosCustom'])) {
                                $val[$i]['img'] = $prevImg;
                            }
                            if (empty($room['imgs']) && ! empty($prev['imgs']) && empty($room['photosCustom'])) {
                                $val[$i]['imgs'] = $prev['imgs'];
                            }
                            unset($val[$i]['clearPhotos']);
                        }
                    }
                } elseif (is_array($val) && $val === [] && ! empty($keys[$k])) {
                    // Jamais remplacer une liste/map existante par un tableau vide
                    continue;
                } elseif (in_array($k, $listKeys, true) && is_array($val)) {
                    $prev = is_array($keys[$k] ?? null) ? $keys[$k] : [];
                    $val = self::mergeById($prev, $val);
                } elseif (in_array($k, $mapKeys, true) && is_array($val)) {
                    $prev = is_array($keys[$k] ?? null) ? $keys[$k] : [];
                    $val = self::mergeAssocMaps($prev, $val);
                }
                $keys[$k] = $val;
                $timestamps[$k] = $nowMs;
                $changed = true;
            }

            if ($changed) {
                self::snapshotCurrent();
                $data = [
                    'keys' => $keys === [] ? new \stdClass : (object) $keys,
                    'timestamps' => $timestamps === [] ? new \stdClass : (object) $timestamps,
                    'updated_at' => now()->toIso8601String(),
                ];
                $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                if ($json !== false) {
                    self::atomicWrite(self::path(), $json);
                }
            }

            return self::load();
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        }
    }
}
