<?php

namespace App\Support;

class RestauCarte
{
    public const GROUP_PHOTOS = [
        'Nos petits déjeuners' => 'petit-dejeuner.jpg',
        'Nos plats marocain' => 'pastilla.jpg',
        'Couscous aux sept légumes / Tfaya' => 'couscous.jpg',
        'Nos saveurs de la mer' => 'poisson.jpg',
        'Nos savoureux plats' => 'grillade.jpg',
        'Nos saveurs de viandes' => 'grillade.jpg',
        'Nos salades' => 'salades.jpg',
        'Nos soupes' => 'salades.jpg',
        'Nos pizzas' => 'pizza.jpg',
        'Nos pastas' => 'pasta.jpg',
        'Nos risottos' => 'risotto.jpg',
        'Beef burgers' => 'burger.jpg',
        'Chicken burgers' => 'burger.jpg',
        'Sandwichs' => 'sandwich.jpg',
        'Mexicain tacos' => 'tacos.jpg',
        'Nos assortiments' => 'sushi-bateau.jpg',
        'Nos speciaux rolls' => 'sushi-bateau.jpg',
        'Nos frys 5 p' => 'frys.jpg',
        'Nos poke bowls' => 'poke.jpg',
        'Nos makis 6 p' => 'makis.jpg',
        'Nos futomaki 5 p' => 'makis.jpg',
        'Nos harumakis 6 p' => 'makis.jpg',
        'Nos speciaux bentos' => 'bento.jpg',
        'Crêpes sucrées' => 'crepe.jpg',
        'Crêpes salées' => 'crepe.jpg',
        'Nos gaufres' => 'dessert.jpg',
        'Nos desserts individuels' => 'patisserie.jpg',
        'Cafés' => 'cafe.jpg',
        'Frappuccino ice coffée' => 'cafe.jpg',
        'Milkshake' => 'cafe.jpg',
        'Boissons rafraîchissantes' => 'matcha.jpg',
        'Detox' => 'detox.jpg',
        'Mojitos' => 'mojito.jpg',
        'Cocktails' => 'mojito.jpg',
        'Jus' => 'jus.jpg',
        'Eaux et sodas' => 'jus.jpg',
    ];

    public const DEFAULT_MENU = 'Nos nouveautés';

    public static function source(): array
    {
        return require resource_path('data/restaurant-carte.php');
    }

    public static function key(string $value): string
    {
        return mb_strtolower(trim($value), 'UTF-8');
    }

    public static function photoUrl(string $src): string
    {
        $src = trim($src);
        if ($src === '') {
            return '';
        }
        if (str_starts_with($src, 'data:') || str_starts_with($src, 'http') || str_starts_with($src, '/')) {
            return $src;
        }

        return asset('images/carte/'.$src);
    }

    public static function groupPhoto(string $title, string $fallback): string
    {
        return asset('images/carte/'.(self::GROUP_PHOTOS[$title] ?? $fallback));
    }

    /** Plats enregistrés dans Carte Plats, sans les supprimés. */
    public static function statePlats(): array
    {
        $keys = (array) (HotelState::load()['keys'] ?? []);
        $rows = $keys['aj_restau_plats'] ?? [];
        if ($rows instanceof \stdClass) {
            $rows = (array) $rows;
        }
        if (! is_array($rows)) {
            return [];
        }
        $out = [];
        foreach ($rows as $row) {
            $row = (array) $row;
            if (! empty($row['_deleted']) || trim((string) ($row['nom'] ?? '')) === '') {
                continue;
            }
            $out[] = $row;
        }

        return $out;
    }

    /**
     * Associe chaque plat enregistré à son menu et sa description d'origine (PDF),
     * quand ces champs n'ont pas encore été saisis dans Carte Plats.
     *
     * @return array<string, array{univers:string, menu:string, desc:string, badge:string}>
     */
    public static function resolved(?array $plats = null): array
    {
        $plats ??= self::statePlats();
        $source = self::source();
        $byLabel = [];
        $pool = [];
        foreach ($source['universes'] as $u) {
            $byLabel[self::key($u['label'])] = $u['id'];
            foreach ($u['groups'] as $g) {
                foreach ($g['items'] as $item) {
                    $pool[] = [
                        'univers' => $u['id'],
                        'menu' => $g['title'],
                        'nom' => self::key((string) ($item['nom'] ?? '')),
                        'desc' => (string) ($item['desc'] ?? ''),
                        'badge' => (string) ($item['badge'] ?? ''),
                        'used' => false,
                    ];
                }
            }
        }

        $out = [];
        foreach ($plats as $p) {
            $id = (string) ($p['id'] ?? '');
            $nom = self::key((string) ($p['nom'] ?? ''));
            $univ = $byLabel[self::key((string) ($p['famille'] ?? ''))] ?? null;
            $match = null;
            foreach ([true, false] as $strict) {
                foreach ($pool as $i => $ref) {
                    if ($ref['used'] || $ref['nom'] !== $nom) {
                        continue;
                    }
                    if ($strict && $univ !== null && $ref['univers'] !== $univ) {
                        continue;
                    }
                    $match = $i;
                    break 2;
                }
            }
            if ($match !== null) {
                $pool[$match]['used'] = true;
                $ref = $pool[$match];
            } else {
                $ref = ['univers' => $univ ?? 'restaurant', 'menu' => self::DEFAULT_MENU, 'desc' => '', 'badge' => ''];
            }
            $out[$id] = [
                'univers' => $univ ?? $ref['univers'],
                'menu' => trim((string) ($p['menu'] ?? '')) !== '' ? trim((string) $p['menu']) : $ref['menu'],
                'desc' => array_key_exists('desc', $p) ? (string) $p['desc'] : $ref['desc'],
                'badge' => (string) ($p['badge'] ?? $ref['badge']),
            ];
        }

        return $out;
    }

    private static function photoPath(string $src): string
    {
        return (string) (parse_url($src, PHP_URL_PATH) ?: $src);
    }

    private static function absolute(string $src): string
    {
        if ($src !== '' && str_starts_with($src, '/') && ! str_starts_with($src, '//')) {
            return url($src);
        }

        return $src;
    }

    /**
     * Carte publique pour l'application mobile (lecture seule).
     * Même source que le site : Carte Plats.
     */
    public static function feed(): array
    {
        $source = self::source();
        $out = [];
        $count = 0;
        foreach (self::universes() as $u) {
            $groups = [];
            foreach ($u['groups'] as $g) {
                $cover = self::absolute($g['photo']);
                $coverPath = self::photoPath($cover);
                $gallery = [$cover];
                $items = [];
                foreach ($g['items'] as $item) {
                    $photos = array_map(fn ($s) => self::absolute($s), $item['photos']);
                    $own = count($photos) > 1 || (bool) array_filter($photos, fn ($s) => self::photoPath($s) !== $coverPath);
                    foreach ($photos as $s) {
                        if ($own && ! in_array($s, $gallery, true) && self::photoPath($s) !== $coverPath) {
                            $gallery[] = $s;
                        }
                    }
                    $items[] = [
                        'id' => $item['id'],
                        'nom' => $item['nom'],
                        'desc' => $item['desc'],
                        'badge' => $item['badge'],
                        'prix' => $item['prix'],
                        'amount' => $item['amount'] ?? 0,
                        'photos' => $own ? $photos : [],
                    ];
                    $count++;
                }
                foreach ($u['groups'] as $alt) {
                    $altPhoto = self::absolute($alt['photo']);
                    if (! in_array($altPhoto, $gallery, true)) {
                        $gallery[] = $altPhoto;
                    }
                }
                $groups[] = [
                    'title' => $g['title'],
                    'note' => $g['note'],
                    'photo' => $cover,
                    'gallery' => $gallery,
                    'items' => $items,
                ];
            }
            $out[] = [
                'id' => $u['id'],
                'label' => $u['label'],
                'kicker' => $u['kicker'] ?? '',
                'lead' => $u['lead'] ?? '',
                'photo' => self::absolute(self::photoUrl((string) ($u['photo'] ?? ''))),
                'groups' => $groups,
            ];
        }

        return [
            'version' => substr(md5(json_encode($out)), 0, 12),
            'name' => 'Restaurant Aljazeera',
            'phone' => $source['phone'],
            'phone_href' => $source['phone_href'],
            'download' => route('restaurant.download'),
            'count' => $count,
            'universes' => $out,
        ];
    }

    /**
     * Plats que l'on peut commander, avec le prix enregistré dans Carte Plats.
     *
     * @return array<string, array{nom:string, prix:float}>
     */
    public static function orderable(): array
    {
        $out = [];
        foreach (self::statePlats() as $p) {
            $id = (string) ($p['id'] ?? '');
            $prix = round((float) ($p['prix'] ?? 0), 2);
            if ($id !== '' && $prix > 0) {
                $out[$id] = ['nom' => trim((string) $p['nom']), 'prix' => $prix];
            }
        }

        return $out;
    }

    /** Photo importée d'un plat, décodée depuis Carte Plats. */
    public static function photoData(string $id, int $index): ?array
    {
        foreach (self::statePlats() as $p) {
            if ((string) ($p['id'] ?? '') !== $id) {
                continue;
            }
            $photos = $p['photos'] ?? [];
            if ($photos instanceof \stdClass) {
                $photos = (array) $photos;
            }
            if (! is_array($photos) || ! $photos) {
                $photos = ! empty($p['photo']) ? [$p['photo']] : [];
            }
            $src = (string) (array_values($photos)[$index] ?? '');
            if (! preg_match('#^data:(image/(?:jpeg|png|webp|gif));base64,(.+)$#s', $src, $m)) {
                return null;
            }
            $bin = base64_decode($m[2], true);

            return $bin === false ? null : ['type' => $m[1], 'body' => $bin];
        }

        return null;
    }

    /** Catégories et menus proposés dans Carte Plats. */
    public static function menus(): array
    {
        $source = self::source();
        $resolved = self::resolved();
        $out = [];
        foreach ($source['universes'] as $u) {
            $titles = array_map(fn ($g) => $g['title'], $u['groups']);
            foreach ($resolved as $r) {
                if ($r['univers'] === $u['id'] && ! in_array($r['menu'], $titles, true)) {
                    $titles[] = $r['menu'];
                }
            }
            $out[] = ['id' => $u['id'], 'label' => $u['label'], 'menus' => $titles];
        }

        return $out;
    }

    /**
     * Carte publique construite depuis Carte Plats.
     * Si Carte Plats est vide, la carte du PDF est affichée telle quelle.
     */
    public static function universes(): array
    {
        $source = self::source();
        $plats = self::statePlats();
        if (! $plats) {
            return self::fromSource($source);
        }
        $resolved = self::resolved($plats);

        $out = [];
        foreach ($source['universes'] as $u) {
            $groups = [];
            foreach ($u['groups'] as $g) {
                $groups[$g['title']] = ['title' => $g['title'], 'note' => $g['note'] ?? '', 'photo' => self::groupPhoto($g['title'], $u['photo']), 'items' => []];
            }
            $out[$u['id']] = [
                'id' => $u['id'],
                'label' => $u['label'],
                'kicker' => $u['kicker'] ?? '',
                'photo' => $u['photo'],
                'lead' => $u['lead'] ?? '',
                'groups' => $groups,
            ];
        }

        foreach ($plats as $p) {
            $r = $resolved[(string) ($p['id'] ?? '')] ?? null;
            if (! $r || ! isset($out[$r['univers']])) {
                continue;
            }
            $menu = $r['menu'];
            if (! isset($out[$r['univers']]['groups'][$menu])) {
                $out[$r['univers']]['groups'][$menu] = [
                    'title' => $menu,
                    'note' => '',
                    'photo' => self::groupPhoto($menu, $out[$r['univers']]['photo']),
                    'items' => [],
                ];
            }
            $photos = $p['photos'] ?? [];
            if ($photos instanceof \stdClass) {
                $photos = (array) $photos;
            }
            if (! is_array($photos) || ! $photos) {
                $photos = ! empty($p['photo']) ? [$p['photo']] : [];
            }
            $urls = [];
            foreach (array_values($photos) as $i => $s) {
                $s = (string) $s;
                $urls[] = str_starts_with($s, 'data:')
                    ? route('restaurant.photo', ['id' => (string) $p['id'], 'index' => $i]).'?v='.substr(md5($s), 0, 10)
                    : self::photoUrl($s);
            }
            $photos = array_values(array_unique(array_filter($urls)));

            $prix = trim((string) ($p['prixLabel'] ?? ''));
            if ($prix === '') {
                $n = (float) ($p['prix'] ?? 0);
                $prix = $n > 0 ? (fmod($n, 1.0) == 0.0 ? (string) (int) $n : number_format($n, 2, '.', '')).' DH' : 'Sur commande';
            }

            $out[$r['univers']]['groups'][$menu]['items'][] = [
                'id' => (string) ($p['id'] ?? ''),
                'nom' => (string) $p['nom'],
                'desc' => $r['desc'],
                'badge' => $r['badge'],
                'prix' => $prix,
                'amount' => max(0, round((float) ($p['prix'] ?? 0), 2)),
                'photos' => $photos,
            ];
        }

        foreach ($out as $id => $u) {
            $out[$id]['groups'] = array_values(array_filter($u['groups'], fn ($g) => count($g['items']) > 0));
        }

        return array_values(array_filter($out, fn ($u) => count($u['groups']) > 0));
    }

    private static function fromSource(array $source): array
    {
        $out = [];
        foreach ($source['universes'] as $u) {
            $groups = [];
            foreach ($u['groups'] as $g) {
                $groups[] = [
                    'title' => $g['title'],
                    'note' => $g['note'] ?? '',
                    'photo' => self::groupPhoto($g['title'], $u['photo']),
                    'items' => array_map(fn ($item) => [
                        'id' => '',
                        'nom' => (string) $item['nom'],
                        'desc' => (string) ($item['desc'] ?? ''),
                        'badge' => (string) ($item['badge'] ?? ''),
                        'prix' => (string) $item['prix'],
                        'amount' => 0,
                        'photos' => [],
                    ], $g['items']),
                ];
            }
            $u['groups'] = $groups;
            $out[] = $u;
        }

        return $out;
    }
}
