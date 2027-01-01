<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

class HotelPresence
{
    /** Statuts de la feuille de présence ; seuls les deux premiers portent des heures. */
    public const STATUTS = ['present', 'retard', 'absent', 'conge', 'repos', 'maladie', 'autre'];

    public const STATUTS_TRAVAIL = ['present', 'retard'];

    public static function path(): string
    {
        return storage_path('app/hotel_presence.json');
    }

    public static function backupDir(): string
    {
        return storage_path('app/backups');
    }

    private static function dayKey(string $login, string $date): string
    {
        return mb_strtolower(trim($login)).'|'.$date;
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
        $dest = $dir.DIRECTORY_SEPARATOR."hotel_presence_{$stamp}.json";
        if (! File::exists($dest)) {
            File::copy($path, $dest);
        }
        $files = glob($dir.DIRECTORY_SEPARATOR.'hotel_presence_*.json') ?: [];
        rsort($files);
        foreach (array_slice($files, 40) as $old) {
            @unlink($old);
        }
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

    public static function load(): array
    {
        $path = self::path();
        if (! File::exists($path)) {
            return ['entries' => [], 'closed' => (object) [], 'updated_at' => null];
        }
        $data = json_decode(DeveloperMask::scrubJson(File::get($path)), true) ?: [];
        $entries = is_array($data['entries'] ?? null) ? array_values($data['entries']) : [];
        // Heures = Pointage (fiche personnel) uniquement
        $entries = array_values(array_filter($entries, [self::class, 'isPointageRow']));

        return [
            'entries' => $entries,
            'closed' => self::closedFrom($data),
            'updated_at' => $data['updated_at'] ?? null,
        ];
    }

    private static function closedFrom(array $data): object
    {
        return (object) (is_array($data['closed'] ?? null) ? $data['closed'] : []);
    }

    /** La Direction a consulté la feuille clôturée (retire la notification). */
    public static function markSeen(string $date): array
    {
        $date = substr(trim($date), 0, 10);
        $lock = @fopen(self::path().'.lock', 'c');
        if ($lock) {
            @flock($lock, LOCK_EX);
        }
        try {
            $loaded = self::load();
            $closed = (array) $loaded['closed'];
            if (! isset($closed[$date]) || ! empty($closed[$date]['vuDirection'])) {
                return $loaded;
            }
            $closed[$date]['vuDirection'] = true;
            $closed[$date]['vuAt'] = now()->toIso8601String();

            return self::writeEntries(self::indexById($loaded['entries']), $closed);
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        }
    }

    public static function isClosed(string $date): bool
    {
        $closed = (array) self::load()['closed'];

        return isset($closed[substr(trim($date), 0, 10)]);
    }

    /** Ligne issue du Pointage (ID Pe…) — exclut les restes login / édition sans fiche. */
    private static function isPointageRow(mixed $row): bool
    {
        if (! is_array($row)) {
            return false;
        }
        $peId = trim((string) ($row['peId'] ?? ''));
        if ($peId !== '') {
            return true;
        }
        $src = (string) ($row['source'] ?? '');

        return $src === 'pointage';
    }

    /** Purge définitive des lignes hors Pointage (login / heartbeat / sans peId). */
    public static function purgeLoginSources(): array
    {
        $lock = @fopen(self::path().'.lock', 'c');
        if ($lock) {
            @flock($lock, LOCK_EX);
        }
        try {
            $path = self::path();
            if (! File::exists($path)) {
                return ['entries' => [], 'closed' => (object) [], 'updated_at' => null];
            }
            $data = json_decode(DeveloperMask::scrubJson(File::get($path)), true) ?: [];
            $entries = is_array($data['entries'] ?? null) ? array_values($data['entries']) : [];
            $kept = array_values(array_filter($entries, [self::class, 'isPointageRow']));
            // Ne réécrire le fichier que si des lignes hors pointage ont été retirées
            // (évite d'écraser saisiParNom lors des GET /presence toutes les 30s)
            if (count($kept) === count($entries)) {
                return [
                    'entries' => $kept,
                    'closed' => self::closedFrom($data),
                    'updated_at' => $data['updated_at'] ?? null,
                ];
            }

            return self::writeEntries(self::indexById($kept));
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        }
    }

    /** Backfill chargé(e) de saisie manquant sur une date (ex. journée déjà pointée). */
    public static function backfillSaisiPar(string $date, string $login, string $nom): array
    {
        $date = substr(trim($date), 0, 10);
        $login = trim($login);
        $nom = trim($nom);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ($login === '' && $nom === '')) {
            return self::load();
        }
        $lock = @fopen(self::path().'.lock', 'c');
        if ($lock) {
            @flock($lock, LOCK_EX);
        }
        try {
            $loaded = self::load();
            $byId = self::indexById($loaded['entries']);
            $changed = false;
            foreach ($byId as $id => $row) {
                if (! is_array($row)) {
                    continue;
                }
                if (substr((string) ($row['date'] ?? ''), 0, 10) !== $date) {
                    continue;
                }
                $empty = empty($row['saisiParNom']) && empty($row['saisiParLogin'])
                    && empty($row['modifieParNom']) && empty($row['modifieParLogin']);
                if (! $empty) {
                    continue;
                }
                $row['saisiParLogin'] = $login !== '' ? $login : $nom;
                $row['saisiParNom'] = $nom !== '' ? $nom : $login;
                $row['modifieParLogin'] = $row['saisiParLogin'];
                $row['modifieParNom'] = $row['saisiParNom'];
                $byId[$id] = $row;
                $changed = true;
            }
            if (! $changed) {
                return $loaded;
            }

            return self::writeEntries($byId);
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        }
    }

    private static function writeEntries(array $byId, ?array $closed = null): array
    {
        if ($closed === null) {
            $current = File::exists(self::path()) ? (json_decode(DeveloperMask::scrubJson(File::get(self::path())), true) ?: []) : [];
            $closed = (array) self::closedFrom($current);
        }
        self::snapshotCurrent();
        $entries = array_values($byId);
        usort($entries, function ($a, $b) {
            $da = (string) ($a['date'] ?? '');
            $db = (string) ($b['date'] ?? '');
            if ($da !== $db) {
                return strcmp($db, $da);
            }

            return strcmp((string) ($a['nom'] ?? $a['login'] ?? ''), (string) ($b['nom'] ?? $b['login'] ?? ''));
        });
        ksort($closed);
        $data = [
            'entries' => $entries,
            'closed' => (object) $closed,
            'updated_at' => now()->toIso8601String(),
        ];
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if ($json !== false) {
            self::atomicWrite(self::path(), $json);
        }

        return $data;
    }

    private static function indexById(array $entries): array
    {
        $byId = [];
        foreach ($entries as $row) {
            if (! is_array($row)) {
                continue;
            }
            $id = (string) ($row['id'] ?? '');
            if ($id === '') {
                $login = (string) ($row['login'] ?? '');
                $date = substr((string) ($row['date'] ?? ''), 0, 10);
                if ($login === '' || $date === '') {
                    continue;
                }
                $id = self::dayKey($login, $date);
            }
            if (isset($byId[$id])) {
                // Conserver la version la plus complète (arrivée la plus tôt, départ le plus tard)
                $byId[$id] = self::mergeEntry($byId[$id], $row);
            } else {
                $row['id'] = $id;
                $byId[$id] = $row;
            }
        }

        return $byId;
    }

    private static function mergeEntry(array $a, array $b): array
    {
        $out = array_merge($a, $b);
        $out['id'] = (string) ($a['id'] ?? $b['id'] ?? '');
        // Arrivée = la plus tôt (premier accès)
        $aa = (string) ($a['arrivee'] ?? '');
        $ba = (string) ($b['arrivee'] ?? '');
        if ($aa !== '' && $ba !== '') {
            $out['arrivee'] = strcmp($aa, $ba) <= 0 ? $aa : $ba;
        } elseif ($aa !== '') {
            $out['arrivee'] = $aa;
        } elseif ($ba !== '') {
            $out['arrivee'] = $ba;
        }
        // Départ = le plus tard (dernière déconnexion)
        $ad = (string) ($a['depart'] ?? '');
        $bd = (string) ($b['depart'] ?? '');
        if ($ad !== '' && $bd !== '') {
            $out['depart'] = strcmp($ad, $bd) >= 0 ? $ad : $bd;
        } elseif ($ad !== '') {
            $out['depart'] = $ad;
        } elseif ($bd !== '') {
            $out['depart'] = $bd;
        }
        $al = (string) ($a['lastSeen'] ?? '');
        $bl = (string) ($b['lastSeen'] ?? '');
        if ($al !== '' && $bl !== '') {
            $out['lastSeen'] = strcmp($al, $bl) >= 0 ? $al : $bl;
        } elseif ($bl !== '') {
            $out['lastSeen'] = $bl;
        } elseif ($al !== '') {
            $out['lastSeen'] = $al;
        }
        if (empty($out['nom']) && ! empty($a['nom'])) {
            $out['nom'] = $a['nom'];
        }
        if (empty($out['login']) && ! empty($a['login'])) {
            $out['login'] = $a['login'];
        }
        if (empty($out['peId']) && ! empty($a['peId'])) {
            $out['peId'] = $a['peId'];
        }
        if (empty($out['remarque']) && ! empty($a['remarque'])) {
            $out['remarque'] = $a['remarque'];
        }
        if (empty($out['saisiParNom']) && ! empty($a['saisiParNom'])) {
            $out['saisiParNom'] = $a['saisiParNom'];
        }
        if (empty($out['saisiParLogin']) && ! empty($a['saisiParLogin'])) {
            $out['saisiParLogin'] = $a['saisiParLogin'];
        }
        if (empty($out['modifieParNom']) && ! empty($a['modifieParNom'])) {
            $out['modifieParNom'] = $a['modifieParNom'];
        }
        if (empty($out['modifieParLogin']) && ! empty($a['modifieParLogin'])) {
            $out['modifieParLogin'] = $a['modifieParLogin'];
        }

        return $out;
    }

    /**
     * Saisie Pointage (fiche personnel) : upsert 1 ligne / personne / jour.
     * Clé = peId|date ; rattache aussi une ligne login existante du même nom/jour.
     */
    public static function upsertPointage(
        string $peId,
        string $nom,
        string $date,
        ?string $arriveeIso,
        ?string $departIso = null,
        ?string $remarque = null,
        ?string $saisiParLogin = null,
        ?string $saisiParNom = null,
        ?string $statut = null
    ): array {
        $peId = trim($peId);
        $nom = trim($nom);
        $date = substr(trim($date), 0, 10);
        $statut = in_array($statut, self::STATUTS, true) ? $statut : 'present';
        $travail = in_array($statut, self::STATUTS_TRAVAIL, true);
        if (! $travail) {
            $arriveeIso = null;
            $departIso = null;
        }
        if ($peId === '' || $nom === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ($travail && (string) $arriveeIso === '')) {
            return self::load();
        }
        $lock = @fopen(self::path().'.lock', 'c');
        if ($lock) {
            @flock($lock, LOCK_EX);
        }
        try {
            $loaded = self::load();
            $byId = self::indexById($loaded['entries']);
            $targetId = self::dayKey($peId, $date);
            $foundId = null;
            $nomLower = mb_strtolower($nom);
            $peLower = mb_strtolower($peId);

            foreach ($byId as $id => $row) {
                $rowDate = substr((string) ($row['date'] ?? ''), 0, 10);
                if ($rowDate !== $date) {
                    continue;
                }
                $rowPe = mb_strtolower(trim((string) ($row['peId'] ?? '')));
                $rowLogin = mb_strtolower(trim((string) ($row['login'] ?? '')));
                $rowNom = mb_strtolower(trim((string) ($row['nom'] ?? '')));
                if ($rowPe === $peLower || $rowLogin === $peLower || $id === $targetId || $rowNom === $nomLower) {
                    $foundId = $id;
                    break;
                }
            }

            $id = $foundId ?: $targetId;
            $prev = $byId[$id] ?? null;
            $row = is_array($prev) ? $prev : [];
            if (is_array($prev) && isset(((array) $loaded['closed'])[$date])) {
                $row['corrections'] = array_values(array_merge(is_array($row['corrections'] ?? null) ? $row['corrections'] : [], [[
                    'at' => now()->toIso8601String(),
                    'par' => trim((string) ($saisiParNom ?: $saisiParLogin)),
                    'avant' => [
                        'statut' => $prev['statut'] ?? 'present',
                        'arrivee' => $prev['arrivee'] ?? null,
                        'depart' => $prev['depart'] ?? null,
                    ],
                ]]));
            }
            $row['id'] = $id;
            $row['date'] = $date;
            $row['peId'] = $peId;
            $row['login'] = (string) ($row['login'] ?? $peId);
            $row['nom'] = $nom;
            $row['statut'] = $statut;
            $row['arrivee'] = $arriveeIso ?: null;
            $row['depart'] = $departIso ?: null;
            $row['lastSeen'] = $departIso ?: ($arriveeIso ?: now()->toIso8601String());
            $row['remarque'] = $remarque !== null ? trim($remarque) : ($row['remarque'] ?? '');
            $row['source'] = 'pointage';
            $row['editedAt'] = now()->toIso8601String();
            $saisiLogin = trim((string) $saisiParLogin);
            $saisiNom = trim((string) $saisiParNom);
            if ($saisiLogin !== '' || $saisiNom !== '') {
                $loginVal = $saisiLogin !== '' ? $saisiLogin : ($saisiNom ?: null);
                $nomVal = $saisiNom !== '' ? $saisiNom : ($saisiLogin ?: null);
                // Premier auteur : figé ; chaque saisie met à jour le modificateur
                if (empty($row['saisiParLogin']) && empty($row['saisiParNom'])) {
                    $row['saisiParLogin'] = $loginVal;
                    $row['saisiParNom'] = $nomVal;
                }
                $row['modifieParLogin'] = $loginVal;
                $row['modifieParNom'] = $nomVal;
            }
            if (! empty($row['depart']) && strcmp((string) $row['depart'], (string) $row['arrivee']) < 0) {
                $row['depart'] = $row['arrivee'];
            }
            $byId[$id] = $row;

            return self::writeEntries($byId);
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        }
    }

    /** Connexion : première Entrée du jour pour la fiche liée au compte. */
    public static function autoArrivee(string $login, string $nom, ?string $code = null): void
    {
        try {
            self::writeAutoArrivee($login, $nom, $code);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private static function writeAutoArrivee(string $login, string $nom, ?string $code): void
    {
        $staff = self::staffForAccount($login, $nom, $code);
        if ($staff === null || DeveloperMask::isDeveloper($login)) {
            return;
        }

        $now = HotelExercice::clock();
        $date = $now->toDateString();
        if (self::isClosed($date) || ! self::contractCovers($staff, $date)) {
            return;
        }
        $existing = self::dayRow((string) $staff['id'], $date);
        $statut = (string) ($existing['statut'] ?? '');
        if ($existing !== null && ($statut !== '' || ! empty($existing['arrivee']))) {
            return;
        }

        self::upsertPointage(
            (string) $staff['id'],
            (string) $staff['nom'],
            $date,
            $now->toIso8601String(),
            null,
            null,
            $login,
            $nom !== '' ? $nom : $login,
            'present'
        );
    }

    /** Déconnexion : Sortie du jour si l'Entrée est déjà enregistrée. */
    public static function autoSortie(string $login, string $nom, ?string $code = null): void
    {
        try {
            self::writeAutoSortie($login, $nom, $code);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private static function writeAutoSortie(string $login, string $nom, ?string $code): void
    {
        $staff = self::staffForAccount($login, $nom, $code);
        if ($staff === null || DeveloperMask::isDeveloper($login)) {
            return;
        }

        $now = HotelExercice::clock();
        $date = $now->toDateString();
        if (self::isClosed($date)) {
            return;
        }

        $row = self::dayRow((string) $staff['id'], $date);
        $statut = (string) ($row['statut'] ?? '');
        if ($row === null || ! in_array($statut, self::STATUTS_TRAVAIL, true) || empty($row['arrivee']) || ! empty($row['depart'])) {
            return;
        }

        self::upsertPointage(
            (string) $staff['id'],
            (string) ($staff['nom'] ?? $nom),
            $date,
            (string) $row['arrivee'],
            $now->toIso8601String(),
            null,
            $login,
            $nom !== '' ? $nom : $login,
            $statut
        );
    }

    /** @return array<string,mixed>|null */
    private static function staffForAccount(string $login, string $nom, ?string $code): ?array
    {
        $keys = (array) (HotelState::load()['keys'] ?? []);
        $list = $keys['aj_pers'] ?? [];
        if (! is_array($list)) {
            return null;
        }

        $code = trim((string) $code);
        $loginKey = self::nameKey($login);
        $nomKey = self::nameKey($nom);
        $byName = [];
        foreach ($list as $row) {
            if (! is_array($row) || ! empty($row['_deleted']) || trim((string) ($row['id'] ?? '')) === '' || trim((string) ($row['nom'] ?? '')) === '') {
                continue;
            }
            $id = trim((string) $row['id']);
            if ($code !== '' && (strcasecmp($id, $code) === 0 || strcasecmp(trim((string) ($row['userCode'] ?? '')), $code) === 0)) {
                return $row;
            }
            $rowNom = self::nameKey((string) $row['nom']);
            $rowLogin = self::nameKey((string) ($row['login'] ?? ''));
            if (($nomKey !== '' && $rowNom === $nomKey) || ($loginKey !== '' && $rowLogin === $loginKey)) {
                $byName[$id] = $row;
            }
        }

        return count($byName) === 1 ? array_values($byName)[0] : null;
    }

    private static function nameKey(string $value): string
    {
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? '';

        return mb_strtolower($value);
    }

    /** @param  array<string,mixed>  $staff */
    private static function contractCovers(array $staff, string $date): bool
    {
        $debut = substr(trim((string) ($staff['debut'] ?? '')), 0, 10);
        $fin = substr(trim((string) ($staff['fin'] ?? '')), 0, 10);

        return ($debut === '' || $debut <= $date) && ($fin === '' || $fin >= $date);
    }

    /** @return array<string,mixed>|null */
    private static function dayRow(string $peId, string $date): ?array
    {
        $pe = mb_strtolower(trim($peId));
        foreach (self::load()['entries'] as $row) {
            if (! is_array($row) || substr((string) ($row['date'] ?? ''), 0, 10) !== $date) {
                continue;
            }
            $rowPe = mb_strtolower(trim((string) ($row['peId'] ?? '')));
            if ($rowPe === $pe) {
                return $row;
            }
        }

        return null;
    }

    /**
     * Clôture de la feuille du jour : chaque personne attendue doit avoir un statut.
     *
     * @param  array<int,string>  $peIds  effectif attendu (fiche personnel active)
     * @return array{ok:bool, missing?:array<int,string>, data?:array}
     */
    public static function closeDay(string $date, array $peIds, string $parLogin, string $parNom): array
    {
        $date = substr(trim($date), 0, 10);
        $peIds = array_values(array_unique(array_filter(array_map(fn ($v) => trim((string) $v), $peIds))));
        $lock = @fopen(self::path().'.lock', 'c');
        if ($lock) {
            @flock($lock, LOCK_EX);
        }
        try {
            $loaded = self::load();
            $closed = (array) $loaded['closed'];
            $done = [];
            $counts = array_fill_keys(self::STATUTS, 0);
            foreach ($loaded['entries'] as $row) {
                if (substr((string) ($row['date'] ?? ''), 0, 10) !== $date) {
                    continue;
                }
                $pe = mb_strtolower(trim((string) ($row['peId'] ?? '')));
                $statut = in_array($row['statut'] ?? null, self::STATUTS, true) ? $row['statut'] : 'present';
                $done[$pe] = $statut;
            }
            $missing = array_values(array_filter($peIds, fn ($pe) => ! isset($done[mb_strtolower($pe)])));
            if ($missing !== []) {
                return ['ok' => false, 'missing' => $missing];
            }
            foreach ($done as $statut) {
                $counts[$statut]++;
            }
            $max = 0;
            foreach ($closed as $info) {
                if (preg_match('/^POI(\d+)$/', (string) ($info['ref'] ?? ''), $m)) {
                    $max = max($max, (int) $m[1]);
                }
            }
            $jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
            $closed[$date] = [
                'ref' => 'POI'.str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT),
                'jour' => $jours[(int) date('w', strtotime($date))],
                'at' => now()->toIso8601String(),
                'parLogin' => $parLogin,
                'parNom' => $parNom !== '' ? $parNom : $parLogin,
                'effectif' => count($done),
                'counts' => $counts,
                'vuDirection' => false,
            ];

            return ['ok' => true, 'data' => self::writeEntries(self::indexById($loaded['entries']), $closed)];
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        }
    }

    /** Premier accès du jour = heure d'arrivée (ne se réécrit jamais). */
    public static function punchIn(string $login, ?string $nom = null): array
    {
        $login = trim($login);
        if ($login === '') {
            return self::load();
        }
        $lock = @fopen(self::path().'.lock', 'c');
        if ($lock) {
            @flock($lock, LOCK_EX);
        }
        try {
            $loaded = self::load();
            $byId = self::indexById($loaded['entries']);
            $date = now()->toDateString();
            $id = self::dayKey($login, $date);
            $now = now()->toIso8601String();
            if (! isset($byId[$id])) {
                $byId[$id] = [
                    'id' => $id,
                    'date' => $date,
                    'login' => $login,
                    'nom' => $nom ?: $login,
                    'arrivee' => $now,
                    'depart' => null,
                    'lastSeen' => $now,
                    'source' => 'login',
                ];
            } else {
                $row = $byId[$id];
                if (empty($row['arrivee'])) {
                    $row['arrivee'] = $now;
                }
                // Reconnexion le même jour : on efface le départ pour marquer « encore présent »
                $row['depart'] = null;
                $row['lastSeen'] = $now;
                if ($nom) {
                    $row['nom'] = $nom;
                }
                $byId[$id] = $row;
            }

            return self::writeEntries($byId);
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        }
    }

    /** Déconnexion = heure de départ. */
    public static function punchOut(string $login): array
    {
        $login = trim($login);
        if ($login === '') {
            return self::load();
        }
        $lock = @fopen(self::path().'.lock', 'c');
        if ($lock) {
            @flock($lock, LOCK_EX);
        }
        try {
            $loaded = self::load();
            $byId = self::indexById($loaded['entries']);
            $date = now()->toDateString();
            $id = self::dayKey($login, $date);
            $now = now()->toIso8601String();
            if (! isset($byId[$id])) {
                $byId[$id] = [
                    'id' => $id,
                    'date' => $date,
                    'login' => $login,
                    'nom' => $login,
                    'arrivee' => $now,
                    'depart' => $now,
                    'lastSeen' => $now,
                    'source' => 'logout',
                ];
            } else {
                $row = $byId[$id];
                $row['depart'] = $now;
                $row['lastSeen'] = $now;
                $byId[$id] = $row;
            }

            return self::writeEntries($byId);
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        }
    }

    /**
     * Correction manuelle (Direction / développeur) : heure d'entrée / départ.
     * $departMode: keep | set | clear
     */
    public static function updateEntry(string $id, ?string $arriveeIso, ?string $departIso = null, string $departMode = 'keep'): array
    {
        $id = trim($id);
        if ($id === '') {
            return self::load();
        }
        $lock = @fopen(self::path().'.lock', 'c');
        if ($lock) {
            @flock($lock, LOCK_EX);
        }
        try {
            $loaded = self::load();
            $byId = self::indexById($loaded['entries']);
            if (! isset($byId[$id])) {
                return $loaded;
            }
            $row = $byId[$id];
            if ($arriveeIso) {
                $row['arrivee'] = $arriveeIso;
            }
            if ($departMode === 'clear') {
                $row['depart'] = null;
            } elseif ($departMode === 'set') {
                $row['depart'] = $departIso ?: null;
            }
            if (! empty($row['depart']) && ! empty($row['arrivee']) && strcmp((string) $row['depart'], (string) $row['arrivee']) < 0) {
                $row['depart'] = $row['arrivee'];
            }
            // Garder la provenance Pointage si la ligne a un peId
            if (empty($row['peId'])) {
                $row['source'] = 'manual';
            } elseif (($row['source'] ?? '') !== 'pointage') {
                $row['source'] = 'pointage';
            }
            $row['editedAt'] = now()->toIso8601String();
            $byId[$id] = $row;

            return self::writeEntries($byId);
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        }
    }

    /** Ping activité (admin ouvert) : met à jour lastSeen sans changer l'arrivée. */
    public static function heartbeat(string $login, ?string $nom = null): array
    {
        $login = trim($login);
        if ($login === '') {
            return self::load();
        }
        $lock = @fopen(self::path().'.lock', 'c');
        if ($lock) {
            @flock($lock, LOCK_EX);
        }
        try {
            $loaded = self::load();
            $byId = self::indexById($loaded['entries']);
            $date = now()->toDateString();
            $id = self::dayKey($login, $date);
            $now = now()->toIso8601String();
            if (! isset($byId[$id])) {
                $byId[$id] = [
                    'id' => $id,
                    'date' => $date,
                    'login' => $login,
                    'nom' => $nom ?: $login,
                    'arrivee' => $now,
                    'depart' => null,
                    'lastSeen' => $now,
                    'source' => 'heartbeat',
                ];
            } else {
                $row = $byId[$id];
                if (empty($row['arrivee'])) {
                    $row['arrivee'] = $now;
                }
                $row['lastSeen'] = $now;
                if ($nom) {
                    $row['nom'] = $nom;
                }
                // Toujours présent tant que l'admin est ouvert
                if (! empty($row['depart']) && strcmp((string) $row['depart'], $now) < 0) {
                    // ne pas rouvrir automatiquement un départ déjà posé par logout
                }
                $byId[$id] = $row;
            }

            return self::writeEntries($byId);
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        }
    }
}
