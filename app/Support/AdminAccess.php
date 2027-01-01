<?php

namespace App\Support;

use App\Models\HotelUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AdminAccess
{
    public const STATE_KEY_MENUS = [
        'aj_ch_catalog' => ['ch-dispo', 'adm-chambres', 'ch-etat'],
        'aj_ch_floors' => ['ch-etages', 'ch-dispo', 'adm-chambres'],
        'aj_cfg_carousel' => ['cfg-carrousel'],
        'aj_cfg_hotel' => ['cfg-hotel'],
        'aj_ch_contenu' => ['ch-dispo', 'adm-chambres', 'ch-etat'],
        'aj_origines' => ['ch-reservations', 'cfg-hotel'],
        'aj_bc_meta' => ['balance', 'adm-archive'],
        'aj_bp_meta' => ['adm-balance-paiement'],
        'aj_frns' => ['fiche'],
        'aj_bons' => ['bon'],
        'aj_regls' => ['regl'],
        'aj_fact_clt' => ['fact-clt'],
        'aj_stock_mv' => ['stock-mouvement'],
        'aj_stock_etat' => ['stock-etat'],
        'aj_etat_cmd' => ['stock-etat', 'bon'],
        'aj_pers' => ['pers-fiche'],
        'aj_ch_hist' => ['adm-archive', 'ch-occupees'],
        'aj_ch_status_log' => ['ch-etat', 'ch-occupees', 'adm-chambres'],
        'aj_restau_plats' => ['restau-carte'],
        'aj_restau_recettes' => ['restau-recette'],
        'aj_mon_suivi' => ['mon-tresorerie'],
        'aj_mon_partenaire' => ['mon-partenaire'],
        'aj_mon_avances' => ['mon-avances'],
    ];

    public const RESERVATION_MENUS = [
        'dashboard', 'ch-reservations', 'ch-occupees', 'ch-etat', 'ch-calendrier',
        'adm-archive', 'adm-archive-sejours', 'mon-arch-jour', 'adm-vue', 'fact-clt', 'adm-balance-clients', 'adm-balance-paiement',
        'bell-alertes',
    ];

    public static function staffSessionValid(Request $request): bool
    {
        if (! Schema::hasTable('hotel_users') || ! Schema::hasColumn('hotel_users', 'auth_epoch')) {
            return true;
        }

        $login = trim((string) $request->session()->get('space_admin_login', ''));
        if ($login === '') {
            $login = trim((string) $request->session()->get('space_facturation_login', ''));
        }
        if ($login === '') {
            $login = trim((string) $request->session()->get('space_commercial_login', ''));
        }
        if ($login === '' || self::isConfiguredSpaceLogin($login)) {
            return true;
        }

        $user = HotelUser::query()
            ->whereRaw('LOWER(login) = ?', [mb_strtolower($login)])
            ->first();
        if (! $user) {
            return true;
        }

        $epoch = max(1, (int) $user->auth_epoch);
        if ($epoch <= 1) {
            return true;
        }

        return (int) $request->session()->get('space_auth_epoch', 0) === $epoch;
    }

    public static function refreshSession(Request $request): void
    {
        $login = trim((string) $request->session()->get('space_admin_login', ''));
        if ($login === '' || ! Schema::hasTable('hotel_users')) {
            return;
        }

        $user = HotelUser::query()
            ->whereRaw('LOWER(login) = ?', [mb_strtolower($login)])
            ->first();

        if (! $user) {
            return;
        }

        $authMatrix = $user->autorisations;
        $hasAuthMatrix = is_array($authMatrix) && $authMatrix !== [];
        $managerProfil = in_array($user->profil, ['Direction', 'Administration'], true);

        $request->session()->put('space_admin_profil', $user->profil);
        $request->session()->put('space_admin_nom', $user->nom);
        $request->session()->put('space_admin_code', (string) $user->code);
        $request->session()->put(
            'space_admin_auth',
            ($managerProfil && ! $hasAuthMatrix) ? null : ($authMatrix ?? [])
        );
    }

    public static function isFullAccess(Request $request): bool
    {
        $login = trim((string) $request->session()->get('space_admin_login', ''));
        $profil = (string) $request->session()->get('space_admin_profil', '');
        $devLogin = trim((string) config('admin_spaces.developer_login', ''));

        if ($devLogin !== '' && strcasecmp($login, $devLogin) === 0) {
            return true;
        }

        if ($profil === '' && self::isConfiguredSpaceLogin($login)) {
            return true;
        }

        if ($profil === '' && in_array($login, config('admin_spaces.admin.manager_logins', []), true)) {
            return true;
        }

        return $request->session()->exists('space_admin_auth')
            && $request->session()->get('space_admin_auth') === null
            && in_array($profil, ['Direction', 'Administration'], true);
    }

    public static function canUseAdmin(Request $request): bool
    {
        if (self::isFullAccess($request)) {
            return true;
        }

        $auth = $request->session()->get('space_admin_auth');
        if (! is_array($auth)) {
            return false;
        }

        foreach ($auth as $menu => $row) {
            if (! is_array($row) || HotelExercice::isAuthKey($menu)) {
                continue;
            }
            foreach (['saisir', 'modifier', 'supprimer', 'imprimer', 'voir'] as $perm) {
                if (! empty($row[$perm])) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function canReadMenus(Request $request, array $menus): bool
    {
        if (self::isFullAccess($request)) {
            return true;
        }

        $auth = $request->session()->get('space_admin_auth');
        if (! is_array($auth)) {
            return false;
        }

        foreach ($menus as $menu) {
            $row = $auth[$menu] ?? null;
            if (! is_array($row)) {
                continue;
            }
            foreach (['saisir', 'modifier', 'supprimer', 'imprimer', 'voir'] as $perm) {
                if (! empty($row[$perm])) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function canWriteMenus(Request $request, array $menus): bool
    {
        if (self::isFullAccess($request)) {
            return true;
        }

        $auth = $request->session()->get('space_admin_auth');
        if (! is_array($auth)) {
            return false;
        }

        foreach ($menus as $menu) {
            $row = $auth[$menu] ?? null;
            if (! is_array($row)) {
                continue;
            }
            if (! empty($row['saisir']) || ! empty($row['modifier']) || ! empty($row['supprimer'])) {
                return true;
            }
        }

        return false;
    }

    public static function canWriteStateKey(Request $request, string $key): bool
    {
        $menus = self::STATE_KEY_MENUS[$key] ?? [];
        if ($menus === []) {
            return self::isFullAccess($request);
        }

        return self::canWriteMenus($request, $menus);
    }

    public static function canReadStateKey(Request $request, string $key): bool
    {
        $menus = self::STATE_KEY_MENUS[$key] ?? [];
        if (in_array($key, ['aj_etat_cmd', 'aj_bons'], true)) {
            $menus[] = 'bell-chef';
        }
        if ($key === 'aj_pers') {
            $menus[] = 'mon-avances';
            $menus[] = 'pers-pointage';
        }
        if ($key === 'aj_origines') {
            $menus[] = 'mon-partenaire';
        }
        if ($menus === []) {
            return self::isFullAccess($request);
        }

        return self::canReadMenus($request, $menus);
    }

    /** @param  array<string,mixed>  $payload */
    public static function filterStatePayload(Request $request, array $payload): array
    {
        $keys = (array) ($payload['keys'] ?? []);
        $filtered = [];
        foreach ($keys as $key => $value) {
            if (self::canReadStateKey($request, (string) $key)) {
                $filtered[$key] = $value;
            }
        }
        if (isset($filtered['aj_pers']) && ! self::canSeePersonnelFile($request) && ! self::canReadMenus($request, ['mon-avances'])) {
            $filtered['aj_pers'] = self::pointageStaff($filtered['aj_pers']);
        }
        $payload['keys'] = $filtered === [] ? new \stdClass : (object) $filtered;

        return $payload;
    }

    /** La fiche détaillée reste à la Direction et au développeur, même si le menu est coché. */
    public static function canSeePersonnelFile(Request $request): bool
    {
        if (self::isFullAccess($request)) {
            return true;
        }

        $login = trim((string) $request->session()->get('space_admin_login', ''));
        $devLogin = trim((string) config('admin_spaces.developer_login', ''));
        if ($devLogin !== '' && strcasecmp($login, $devLogin) === 0) {
            return true;
        }

        return strcasecmp((string) $request->session()->get('space_admin_profil', ''), 'Direction') === 0;
    }

    /** Liste utile au pointage, sans le dossier complet de la fiche personnel. */
    public static function pointageStaff(mixed $list): array
    {
        if (! is_array($list)) {
            return [];
        }
        $keep = ['id', 'nom', 'debut', 'fin', 'entree', 'photo'];
        $out = [];
        foreach ($list as $row) {
            if (! is_array($row) || ! empty($row['_deleted'])) {
                continue;
            }
            $slim = [];
            foreach ($keep as $field) {
                if (array_key_exists($field, $row)) {
                    $slim[$field] = $row[$field];
                }
            }
            if (($slim['id'] ?? '') !== '' || ($slim['nom'] ?? '') !== '') {
                $out[] = $slim;
            }
        }

        return $out;
    }

    /** @return array<string,mixed> */
    public static function emptyReservationsPayload(): array
    {
        return [
            'resas' => new \stdClass,
            'log' => [],
            'statuses' => new \stdClass,
            'updated_at' => null,
            'bootstrap' => true,
        ];
    }

    public static function userCanHandleReservation(HotelUser $user): bool
    {
        $auth = $user->autorisations;
        $hasMatrix = is_array($auth) && $auth !== [];
        if (in_array($user->profil, ['Direction', 'Administration'], true) && ! $hasMatrix) {
            return true;
        }
        if (! is_array($auth)) {
            return false;
        }

        foreach (['ch-reservations', 'ch-occupees'] as $menu) {
            $row = $auth[$menu] ?? null;
            if (! is_array($row)) {
                continue;
            }
            foreach (['saisir', 'modifier', 'supprimer', 'imprimer', 'voir'] as $perm) {
                if (! empty($row[$perm])) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @return list<string> */
    public static function reservationResponsableNames(): array
    {
        if (! Schema::hasTable('hotel_users')) {
            return [];
        }

        $alias = DeveloperMask::ALIAS;

        return HotelUser::query()
            ->orderBy('nom')
            ->get()
            ->filter(fn (HotelUser $user) => self::userCanHandleReservation($user))
            ->map(fn (HotelUser $user) => trim((string) $user->nom))
            ->filter()
            ->reject(fn (string $nom) => strcasecmp($nom, $alias) === 0)
            ->unique(fn (string $nom) => mb_strtolower($nom))
            ->values()
            ->all();
    }

    public static function canManageUsers(Request $request): bool
    {
        if (self::isFullAccess($request)) {
            return true;
        }

        return self::canWriteMenus($request, ['cfg-users']);
    }

    public static function canSendStaffPassword(Request $request): bool
    {
        $login = trim((string) $request->session()->get('space_admin_login', ''));
        $profil = (string) $request->session()->get('space_admin_profil', '');
        $devLogin = trim((string) config('admin_spaces.developer_login', ''));

        if ($devLogin !== '' && strcasecmp($login, $devLogin) === 0) {
            return true;
        }

        if ($profil === 'Direction') {
            return true;
        }

        return $profil === '' && self::isConfiguredSpaceLogin($login) && strcasecmp($login, (string) config('admin_spaces.admin.login', 'Direction')) === 0;
    }

    public static function spacePasswordMatches(?string $configured, string $given): bool
    {
        $configured = (string) $configured;
        if ($configured === '' || $given === '') {
            return false;
        }

        if (self::looksHashed($configured)) {
            return Hash::check($given, $configured);
        }

        if (app()->environment('production')) {
            return false;
        }

        return hash_equals($configured, $given);
    }

    public static function looksHashed(string $value): bool
    {
        return str_starts_with($value, '$2y$')
            || str_starts_with($value, '$2a$')
            || str_starts_with($value, '$2b$');
    }

    private static function isConfiguredSpaceLogin(string $login): bool
    {
        if ($login === '') {
            return false;
        }

        $candidates = [
            config('admin_spaces.admin.login'),
            config('admin_spaces.administration.login'),
            config('admin_spaces.facturation.login'),
            config('admin_spaces.commercial.login'),
            config('admin_spaces.developer_login'),
            'Direction',
            'Administration',
        ];

        foreach ($candidates as $candidate) {
            if (filled($candidate) && strcasecmp($login, (string) $candidate) === 0) {
                return true;
            }
        }

        return false;
    }
}
