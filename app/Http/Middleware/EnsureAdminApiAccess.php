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

        $login = trim((string) $request->session()->get('space_admin_login', ''));
        abort_unless($login !== '', 403, 'Connexion admin requise.');

        AdminAccess::refreshSession($request);

        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            return $next($request);
        }

        $path = '/'.ltrim($request->path(), '/');

        if (str_starts_with($path, '/admin/api/session-keepalive')
            || str_starts_with($path, '/admin/api/presence/heartbeat')
            || str_starts_with($path, '/admin/api/admin-messages')) {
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

        if (str_starts_with($path, '/admin/api/habillage')) {
            abort_unless(
                AdminAccess::canWriteMenus($request, ['cfg-habillage', 'cfg-hotel']),
                403,
                'Autorisation insuffisante pour modifier l’habillage.'
            );

            return $next($request);
        }

        if (str_starts_with($path, '/admin/api/users')) {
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

        if (str_starts_with($path, '/admin/api/web-reservations')) {
            abort_unless(
                AdminAccess::canWriteMenus($request, ['ch-reservations', 'dashboard']),
                403,
                'Autorisation insuffisante pour les réservations en ligne.'
            );

            return $next($request);
        }

        abort_unless(AdminAccess::isFullAccess($request), 403, 'Autorisation insuffisante.');

        return $next($request);
    }
}
