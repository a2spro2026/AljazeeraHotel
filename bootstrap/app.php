<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin.api' => \App\Http\Middleware\EnsureAdminApiAccess::class,
        ]);
        $middleware->trustProxies(at: '*');
        $middleware->append(\App\Http\Middleware\ForceHttps::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $expired = function (Request $request) {
            if ($request->is('espace/*/login')) {
                $space = $request->route('space') ?? 'admin';

                return redirect()->route('app.direction')
                    ->with('login_space', $space)
                    ->with('login_error', 'Session expirée. Réactualisez la page (F5) puis reconnectez-vous.');
            }

            if ($request->is('espace/*/logout')) {
                return redirect()->route('app.direction')
                    ->with('login_error', 'Session expirée. Veuillez vous reconnecter.');
            }

            if ($request->is('admin/api/*') || $request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Jeton de sécurité expiré. Vérification de la session en cours.',
                ], 419);
            }

            return redirect()->back()
                ->withInput($request->except('_token', 'password'))
                ->with('login_error', 'Page expirée. Réactualisez la page puis réessayez.');
        };

        $exceptions->render(function (TokenMismatchException $e, Request $request) use ($expired) {
            return $expired($request);
        });

        $exceptions->render(function (HttpException $e, Request $request) use ($expired) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            return $expired($request);
        });
    })->create();
