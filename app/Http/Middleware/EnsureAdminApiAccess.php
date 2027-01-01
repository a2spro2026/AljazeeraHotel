<?php

namespace App\Http\Middleware;

use App\Support\AdminAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminApiAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->session()->get('space_admin'), 403, 'Connexion admin requise.');

        if (\App\Support\HotelExercice::expired($request)) {
            return \App\Support\HotelExercice::reconnect($request);
        }

        $login = trim((string) $request->session()->get('space_admin_login', ''));
        abort_unless($login !== '', 403, 'Connexion admin requise.');
        abort_unless(AdminAccess::staffSessionValid($request), 403, 'Votre mot de passe a été modifié. Reconnectez-vous.');

        AdminAccess::refreshSession($request);

        $path = '/'.ltrim($request->path(), '/');
        $read = $request->isMethod('GET') || $request->isMethod('HEAD');

        if (str_starts_with($path, '/admin/api/session-keepalive')
            || str_starts_with($path, '/admin/api/presence/heartbeat')) {
            return $next($request);
        }

        if (str_starts_with($path, '/admin/api/users')) {
            abort_unless(
                AdminAccess::canManageUsers($request),
                403,
                'Gestion des utilisateurs réservée à la Direction.'
            );

            return $next($request);
        }

        if ($read) {
            abort_unless(
                $this->canReadPath($request, $path),
                403,
                'Autorisation insuffisante pour consulter ces données.'
            );

            return $next($request);
        }

        if (str_starts_with($path, '/admin/api/admin-messages')) {
            abort_unless(
                AdminAccess::canReadMenus($request, ['bell-msg']),
                403,
                'Autorisation insuffisante pour les messages admin.'
            );

            return $next($request);
        }

        if (str_starts_with($path, '/admin/api/fiche-archive')) {
            abort_unless(
                AdminAccess::canWriteMenus($request, ['ch-reservations', 'ch-occupees']),
                403,
                'Autorisation insuffisante pour archiver une saisie.'
            );

            return $next($request);
        }

        if (str_starts_with($path, '/admin/api/reservations')) {
            abort_unless(
                AdminAccess::canWriteMenus($request, ['ch-reservations', 'ch-occupees']),
                403,
                'Autorisation insuffisante pour modifier les réservations.'
            );

            return $next($request);
        }

        if (str_starts_with($path, '/admin/api/state')) {
            $keys = $request->input('keys', []);
            if (! is_array($keys) || $keys === []) {
                abort_unless(AdminAccess::canUseAdmin($request), 403, 'Autorisation insuffisante.');

                return $next($request);
            }

            foreach (array_keys($keys) as $key) {
                abort_unless(
                    AdminAccess::canWriteStateKey($request, (string) $key),
                    403,
                    'Autorisation insuffisante pour modifier ces données.'
                );
            }

            return $next($request);
        }

        if (str_starts_with($path, '/admin/api/marketing')) {
            if ($path === '/admin/api/marketing/connexion') {
                abort_unless(
                    AdminAccess::canSendStaffPassword($request) || AdminAccess::isFullAccess($request),
                    403,
                    'Connexion des réseaux réservée à la Direction.'
                );
            }
            $menus = ['mkt-biblio', 'mkt-diffusion', 'mkt-balpub'];
            if ($read) {
                abort_unless(AdminAccess::canReadMenus($request, $menus), 403, 'Autorisation insuffisante pour le marketing.');
            } else {
                abort_unless(AdminAccess::canWriteMenus($request, $menus), 403, 'Autorisation insuffisante pour modifier le marketing.');
            }

            return $next($request);
        }

        if (str_starts_with($path, '/admin/api/habillage')) {
            abort_unless(
                AdminAccess::canWriteMenus($request, ['cfg-habillage', 'cfg-hotel']),
                403,
                'Autorisation insuffisante pour modifier l’habillage.'
            );

            return $next($request);
        }

        if (str_starts_with($path, '/admin/api/presence')) {
            abort_unless(
                AdminAccess::canWriteMenus($request, ['pers-pointage']),
                403,
                'Autorisation insuffisante pour le pointage.'
            );

            return $next($request);
        }

        if (str_starts_with($path, '/admin/api/restau-orders/optout')) {
            abort_unless(
                AdminAccess::canWriteMenus($request, ['restau-cmd']),
                403,
                'Autorisation insuffisante pour modifier le fichier clients.'
            );

            return $next($request);
        }

        if (str_starts_with($path, '/admin/api/restau-orders')) {
            abort_unless(
                AdminAccess::canReadMenus($request, ['bell-restau', 'restau-carte', 'restau-cmd']),
                403,
                'Autorisation insuffisante pour les commandes restaurant.'
            );

            return $next($request);
        }

        if (str_starts_with($path, '/admin/api/web-reservations')) {
            abort_unless(
                AdminAccess::canWriteMenus($request, ['ch-reservations', 'dashboard'])
                    || AdminAccess::canReadMenus($request, ['bell-web']),
                403,
                'Autorisation insuffisante pour les réservations en ligne.'
            );

            return $next($request);
        }

        abort_unless(AdminAccess::isFullAccess($request), 403, 'Autorisation insuffisante.');

        return $next($request);
    }

    private function canReadPath(Request $request, string $path): bool
    {
        if (str_starts_with($path, '/admin/api/reservations')
            || str_starts_with($path, '/admin/api/fiche-archive')) {
            return AdminAccess::canReadMenus($request, AdminAccess::RESERVATION_MENUS);
        }

        if (str_starts_with($path, '/admin/api/archive-sejours')) {
            return AdminAccess::canReadMenus($request, [
                'mon-arch-jour', 'adm-archive', 'adm-archive-sejours',
                'mon-tresorerie', 'mon-partenaire', 'mon-avances', 'mon-caisse',
            ]);
        }

        if (str_starts_with($path, '/admin/api/web-reservations')) {
            return AdminAccess::canReadMenus($request, array_merge(AdminAccess::RESERVATION_MENUS, ['bell-web']));
        }

        if (str_starts_with($path, '/admin/api/admin-messages')) {
            return AdminAccess::canReadMenus($request, ['bell-msg']);
        }

        if (str_starts_with($path, '/admin/api/marketing')) {
            return AdminAccess::canReadMenus($request, ['mkt-biblio', 'mkt-diffusion', 'mkt-balpub']);
        }

        if (preg_match('#^/admin/api/restau-orders/(history|clients|stats)#', $path)) {
            return AdminAccess::canReadMenus($request, ['restau-cmd']);
        }

        if (str_starts_with($path, '/admin/api/restau-orders')) {
            return AdminAccess::canReadMenus($request, ['bell-restau', 'restau-carte', 'restau-cmd']);
        }

        if (str_starts_with($path, '/admin/api/state')
            || str_starts_with($path, '/admin/api/appreciations')
            || str_starts_with($path, '/admin/api/presence')) {
            return AdminAccess::canUseAdmin($request);
        }

        return AdminAccess::canUseAdmin($request);
    }
}
