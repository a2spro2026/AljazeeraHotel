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
        'aj_stock_etat' => ['stock-etat', 'stock-fiscal'],
        'aj_pers' => ['pers-fiche'],
        'aj_ch_hist' => ['adm-archive', 'ch-occupees'],
        'aj_ch_status_log' => ['ch-etat', 'ch-occupees', 'adm-chambres'],
    ];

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

        $request->session()->put('space_admin_profil', $user->profil);
        $request->session()->put('space_admin_nom', $user->nom);
        $request->session()->put(
            'space_admin_auth',
            ($user->profil === 'Direction' && ! $hasAuthMatrix) ? null : ($authMatrix ?? [])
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

        if (in_array($profil, ['Direction', 'Administration'], true)) {
            return true;
        }

        if ($profil === '' && self::isConfiguredSpaceLogin($login)) {
            return true;
        }

        if ($request->session()->get('space_admin_auth') === null) {
            return true;
        }

        return in_array($login, config('admin_spaces.admin.manager_logins', []), true)
            && $profil === '';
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

    public static function spacePasswordMatches(?string $configured, string $given): bool
    {
        $configured = (string) $configured;
        if ($configured === '' || $given === '') {
            return false;
        }

        if (self::looksHashed($configured)) {
            return Hash::check($given, $configured);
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
