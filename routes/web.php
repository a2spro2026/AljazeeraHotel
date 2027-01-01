<?php

use App\Http\Controllers\HabillageController;
use App\Http\Controllers\RestauIntroController;
use App\Http\Controllers\HotelAppreciationController;
use App\Http\Controllers\HotelAdminMessageController;
use App\Http\Controllers\HotelDayArchiveController;
use App\Http\Controllers\HotelPresenceController;
use App\Http\Controllers\HotelReservationController;
use App\Http\Controllers\HotelStateController;
use App\Http\Controllers\HotelStayArchiveController;
use App\Http\Controllers\HotelMailConfigController;
use App\Http\Controllers\HotelMarketingController;
use App\Http\Controllers\HotelPasswordRequestController;
use App\Http\Controllers\HotelUserController;
use App\Http\Controllers\HotelWebReservationController;
use App\Models\HotelUser;
use App\Support\StaffLoginOtp;
use App\Support\StaffWelcome;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::view('/chambres', 'chambres')->name('chambres');
Route::view('/services', 'services')->name('services');
Route::get('/restaurant/telecharger', function () {
    return response()
        ->view('restaurant-download')
        ->header('Content-Type', 'text/html; charset=UTF-8')
        ->header('Content-Disposition', 'attachment; filename="carte-restau-aljazeera.html"');
})->name('restaurant.download');
/* Lecture publique (carte, photos, application Restau) : pas de session ni de cookie. */
Route::withoutMiddleware([
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
])->group(function () {
    Route::get('/restaurant/photo/{id}/{index}', function (string $id, int $index) {
        $photo = \App\Support\RestauCarte::photoData($id, $index);
        abort_unless($photo, 404);

        return response($photo['body'], 200, [
            'Content-Type' => $photo['type'],
            'Cache-Control' => 'public, max-age=604800',
        ]);
    })->where(['id' => 'RP\d+', 'index' => '[0-5]'])->name('restaurant.photo');

    /* Application mobile Restau-Aljazeera (PWA installable depuis un lien) */
    Route::get('/restau', function (Request $request) {
        $query = $request->getQueryString();

        return redirect()->to(route('restau.app').($query ? '?'.$query : ''), 301);
    })->name('restau.short');

    Route::get('/app-restau', function (Request $request) {
        $query = $request->getQueryString();

        return redirect()->to(route('restau.install').($query ? '?'.$query : ''), 301);
    })->name('restau.install.short');

    Route::get('/restau-aljazeera/installer', function (Request $request) {
        if ($request->query('source') === 'app') {
            return redirect()->to(route('restau.app').'?source=app');
        }

        $feed = \App\Support\RestauCarte::feed();

        return response()
            ->view('restau-install', ['count' => $feed['count'], 'phone' => $feed['phone'], 'phoneHref' => $feed['phone_href']])
            ->header('Cache-Control', 'no-cache');
    })->name('restau.install');

    Route::get('/restau-aljazeera', function (Request $request) {
        return response()
            ->view('restau-app', [
                'feed' => \App\Support\RestauCarte::feed(),
                'introVideo' => \App\Support\RestauIntro::url(),
                'fromApp' => $request->query('source') === 'app',
            ])
            ->header('Cache-Control', 'no-cache');
    })->name('restau.app');

    Route::get('/restau-aljazeera/carte.json', function () {
        return response()
            ->json(\App\Support\RestauCarte::feed(), 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ->header('Cache-Control', 'no-cache');
    })->middleware('throttle:60,1')->name('restau.feed');

    Route::post('/restau-aljazeera/commande', [\App\Http\Controllers\RestauOrderController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('restau.order');

    Route::get('/restau-aljazeera.webmanifest', function () {
        return response()->json([
            'id' => '/restau-aljazeera-v2',
            'name' => 'Restau-Aljazeera',
            'short_name' => 'Restau Aljazeera',
            'description' => 'La carte du restaurant Al Jazeera : plats, prix et photos.',
            'lang' => 'fr',
            'dir' => 'ltr',
            'start_url' => '/restau-aljazeera?source=app',
            'scope' => '/restau-aljazeera',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'theme_color' => '#2a0d12',
            'background_color' => '#1a090c',
            'categories' => ['food', 'lifestyle'],
            'prefer_related_applications' => false,
            'icons' => [
                ['src' => '/images/restau/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/images/restau/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/images/restau/icon-maskable-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'maskable'],
                ['src' => '/images/restau/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'related_applications' => [
                ['platform' => 'webapp', 'url' => url('/restau-aljazeera.webmanifest')],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json; charset=UTF-8', 'Cache-Control' => 'no-cache'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    })->name('restau.manifest');

    Route::get('/restau-aljazeera-sw.js', function () {
        return response(file_get_contents(resource_path('js/restau-sw.js')), 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Service-Worker-Allowed' => '/restau-aljazeera',
            'Cache-Control' => 'no-cache',
        ]);
    })->name('restau.sw');
});
Route::redirect('/restaurant', '/#carte-restau')->name('restaurant');
Route::view('/galerie', 'galerie')->name('galerie');
Route::view('/apropos', 'apropos')->name('apropos');
Route::view('/calendrier', 'calendrier')->name('calendrier');

Route::view('/contact', 'contact')->name('contact');
Route::post('/contact', function () {
    return redirect()->route('contact')->with('sent', true);
})->name('contact.send');

/*
|--------------------------------------------------------------------------
| Espaces d'administration protégés (Direction / Facturation / Accueil)
|--------------------------------------------------------------------------
*/

// Connexion à un espace
Route::post('/espace/{space}/login', function (Request $request, string $space) {
    $config = config("admin_spaces.$space");
    abort_if(! $config, 404);

    $credentials = $request->validate([
        'login'    => 'required|string',
        'password' => 'required|string',
    ]);

    $legacyLogins = ['khadija@gds.com'];
    if (in_array(strtolower($credentials['login']), array_map('strtolower', $legacyLogins), true)) {
        return redirect()->route('app.direction')
            ->with('login_space', $space)
            ->with('login_error', 'Identifiant obsolète.');
    }

    $configured = filled($config['login']) && filled($config['password']);
    $loginOk = $configured && strcasecmp(trim($credentials['login']), (string) $config['login']) === 0;
    $passwordOk = $configured && \App\Support\AdminAccess::spacePasswordMatches(
        (string) $config['password'],
        trim($credentials['password'])
    );

    $gate = $config['gate'] ?? $space;
    $request->session()->flash('login_statut_ui', is_string($request->input('statut_ui')) ? $request->input('statut_ui') : '');
    $request->session()->flash('login_exercice', is_string($request->input('exercice')) ? $request->input('exercice') : '');

    if ($loginOk && $passwordOk) {
        $request->session()->regenerate();
        $request->session()->put("space_$gate", true);
        $request->session()->put("space_{$gate}_login", $config['login']);
        $request->session()->forget(["space_{$gate}_profil", "space_{$gate}_nom", "space_{$gate}_auth"]);
        if ($gate === 'admin') {
            \App\Support\HotelPresence::autoArrivee((string) $config['login'], (string) $config['login']);
        }
        if ($gate === 'admin') {
            \App\Support\HotelExercice::remember($request, $request->input('exercice'));
        }
        $request->session()->flash(
            'staff_welcome',
            \App\Support\HotelExercice::welcome(
                $request,
                StaffWelcome::accessMessage(
                    \App\Support\DeveloperMask::isDeveloper($config['login']) ? '' : (string) $config['login'],
                    (string) ($config['label'] ?? $gate)
                )
            )
        );

        $appRedirect = trim((string) $request->input('app_redirect', ''));
        if (in_array($appRedirect, ['/app/direction', '/admin-app', '/admin'], true) && in_array($gate, ['admin'], true)) {
            return redirect('/admin');
        }

        return redirect()->route($config['route']);
    }

    $login = trim($credentials['login']);
    $password = trim($credentials['password']);
    $user = HotelUser::whereRaw('LOWER(login) = ?', [mb_strtolower($login)])->first();
    if ($user && Hash::check($password, $user->password)) {
        if (! $user->canOpen($space)) {
            return redirect()->route('app.direction')
                ->with('login_space', $space)
                ->with('login_error', "Votre profil ne donne pas accès à l'espace {$config['label']}.");
        }

        $appRedirect = trim((string) $request->input('app_redirect', ''));
        if (StaffLoginOtp::required($user)) {
            return StaffLoginOtp::begin($request, $user, [
                'space' => $space,
                'gate' => $gate,
                'app_redirect' => $appRedirect,
            ]);
        }

        return StaffLoginOtp::finishUser($request, $user, $space, $gate, $appRedirect);
    }

    return redirect()->route('app.direction')
        ->with('login_space', $space)
        ->with('login_error', 'Identifiant ou mot de passe incorrect.');
})->middleware('throttle:10,1')->name('space.login');

Route::post('/espace/login/code', function (Request $request) {
    $data = $request->validate([
        'code' => ['required', 'string', 'regex:/^\d{6}$/'],
    ], [
        'code.required' => 'Saisissez le code à 6 chiffres.',
        'code.regex' => 'Le code doit contenir 6 chiffres.',
    ]);

    return StaffLoginOtp::verify($request, $data['code']);
})->middleware('throttle:10,1')->name('space.login.code');

Route::post('/espace/login/code/renvoyer', function (Request $request) {
    return StaffLoginOtp::resend($request);
})->middleware('throttle:5,1')->name('space.login.code.resend');

// Choix unique de l'exercice, juste après la connexion d'un utilisateur autorisé
Route::post('/espace/login/exercice', function (Request $request) {
    if (! $request->session()->get('space_admin')) {
        return redirect()->route('app.direction');
    }
    \App\Support\AdminAccess::refreshSession($request);

    return redirect(\App\Support\HotelExercice::confirm($request, $request->input('exercice')));
})->middleware('throttle:20,1')->name('space.login.exercice');

Route::post('/espace/mot-de-passe-oublie', [HotelPasswordRequestController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('space.login.forgot');

// Déconnexion d'un espace
Route::post('/espace/{space}/logout', function (Request $request, string $space) {
    StaffLoginOtp::clear($request);
    $logoutLogin = trim((string) $request->session()->get('space_admin_login', $request->session()->get("space_{$space}_login", '')));
    $logoutNom = trim((string) $request->session()->get('space_admin_nom', ''));
    $logoutCode = trim((string) $request->session()->get('space_admin_code', ''));
    if ($logoutLogin !== '') {
        \App\Support\HotelPresence::autoSortie($logoutLogin, $logoutNom !== '' ? $logoutNom : $logoutLogin, $logoutCode !== '' ? $logoutCode : null);
    }
    $request->session()->forget([
        "space_$space",
        "space_{$space}_login",
        "space_{$space}_profil",
        "space_{$space}_nom",
        "space_{$space}_auth",
    ]);
    if ($space === 'admin' || $request->session()->get('space_admin')) {
        $request->session()->forget([
            'space_admin',
            'space_admin_login',
            'space_admin_profil',
            'space_admin_nom',
            'space_admin_auth',
            'space_admin_code',
        ]);
    }

    $appRedirect = trim((string) $request->input('app_redirect', ''));
    $toDirection = in_array($appRedirect, ['/app/direction', '/admin-app', '/admin'], true) || $space === 'admin';

    // Nouvelle session propre : pas de réouverture auto, formulaire login vide
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    if ($toDirection) {
        return redirect('/admin-app?logout=1')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    return redirect()->route('app.direction');
})->name('space.logout');

// Utilisateurs de l'hôtel (gestion réservée à la Direction)
Route::middleware('admin.api')->group(function () {
    Route::post('/admin/api/habillage', [HabillageController::class, 'update']);
    Route::delete('/admin/api/habillage', [HabillageController::class, 'destroy']);
    Route::get('/admin/api/habillage/restau-video', [RestauIntroController::class, 'show']);
    Route::post('/admin/api/habillage/restau-video', [RestauIntroController::class, 'store']);
    Route::delete('/admin/api/habillage/restau-video', [RestauIntroController::class, 'destroy']);
    Route::post('/admin/api/habillage/restau-video/{id}/activate', [RestauIntroController::class, 'activate'])->where('id', '[A-Za-z0-9_-]+');
    Route::post('/admin/api/habillage/restau-video/{id}/schedule', [RestauIntroController::class, 'schedule'])->where('id', '[A-Za-z0-9_-]+');
    Route::delete('/admin/api/habillage/restau-video/{id}', [RestauIntroController::class, 'remove'])->where('id', '[A-Za-z0-9_-]+');

    Route::get('/admin/api/marketing', [HotelMarketingController::class, 'index']);
    Route::post('/admin/api/marketing/biblio', [HotelMarketingController::class, 'storeLibrary']);
    Route::get('/admin/api/marketing/biblio/{id}/fichier', [HotelMarketingController::class, 'file'])->where('id', '[A-Za-z0-9]+');
    Route::delete('/admin/api/marketing/biblio/{id}', [HotelMarketingController::class, 'destroyLibrary'])->where('id', '[A-Za-z0-9]+');
    Route::post('/admin/api/marketing/diffusion', [HotelMarketingController::class, 'storeCampaign']);
    Route::post('/admin/api/marketing/diffusion/{id}/publier', [HotelMarketingController::class, 'publish'])->where('id', '[A-Za-z0-9]+');
    Route::post('/admin/api/marketing/diffusion/{id}/ads', [HotelMarketingController::class, 'ads'])->where('id', '[A-Za-z0-9]+');
    Route::post('/admin/api/marketing/balance/{id}/payer', [HotelMarketingController::class, 'pay'])->where('id', '[A-Za-z0-9]+');
    Route::post('/admin/api/marketing/connexion', [HotelMarketingController::class, 'saveConnection']);

    Route::get('/admin/api/mail-config', [HotelMailConfigController::class, 'show']);
    Route::post('/admin/api/mail-config', [HotelMailConfigController::class, 'update']);
    Route::post('/admin/api/mail-config/essai', [HotelMailConfigController::class, 'test']);

    Route::prefix('admin/api/users')->controller(HotelUserController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/password-requests', [HotelPasswordRequestController::class, 'index']);
        Route::post('/password-requests/{id}/envoyer', [HotelPasswordRequestController::class, 'send'])->whereNumber('id');
        Route::get('/{code}', 'show');
        Route::post('/{code}/auth', 'saveAuth');
        Route::delete('/{code}', 'destroy');
    });

    Route::prefix('admin/api/presence')->controller(HotelPresenceController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/heartbeat', 'heartbeat');
        Route::post('/pointage', 'pointage');
        Route::post('/cloture', 'cloture');
        Route::post('/vu', 'vu');
        Route::post('/update', 'update');
    });

    Route::get('/admin/api/session-keepalive', function (Request $request) {
        abort_unless($request->session()->get('space_admin'), 403, 'Connexion admin requise.');

        return response()->json([
            'ok' => true,
            'csrf' => csrf_token(),
            'lifetime_minutes' => (int) config('session.lifetime', 120),
            'login' => \App\Support\DeveloperMask::name($request->session()->get('space_admin_login', '')),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    });

    Route::prefix('admin/api/reservations')->controller(HotelReservationController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
    });

    Route::get('/admin/api/fiche-archive', [HotelDayArchiveController::class, 'index']);
    Route::post('/admin/api/fiche-archive', [HotelDayArchiveController::class, 'capture']);
    Route::get('/admin/api/archive-sejours', [HotelStayArchiveController::class, 'index']);
    Route::get('/admin/api/archive-sejours/{id}/voir', [HotelStayArchiveController::class, 'view'])->where('id', '\d{4}-\d{2}-\d{2}');
    Route::get('/admin/api/archive-sejours/{id}', [HotelStayArchiveController::class, 'download'])->where('id', '\d{4}-\d{2}-\d{2}');

    Route::prefix('admin/api/admin-messages')->controller(HotelAdminMessageController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::post('/{id}/apply', 'apply');
    });

    Route::prefix('admin/api/state')->controller(HotelStateController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
    });

    Route::prefix('admin/api/web-reservations')->controller(HotelWebReservationController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/unread', 'unread');
        Route::post('/read', 'markRead');
        Route::post('/remove', 'remove');
    });

    Route::prefix('admin/api/restau-orders')->controller(\App\Http\Controllers\RestauOrderController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/read', 'markRead');
        Route::post('/status', 'status');
        Route::post('/remove', 'remove');
        Route::get('/history', 'history');
        Route::get('/clients', 'clients');
        Route::get('/stats', 'stats');
        Route::post('/optout', 'optout');
    });

    Route::get('/admin/api/appreciations', [HotelAppreciationController::class, 'adminIndex']);
});

Route::post('/api/web-reservations', [HotelWebReservationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('web.reservations.store');

Route::get('/api/appreciations', [HotelAppreciationController::class, 'index'])
    ->name('appreciations.index');
Route::post('/api/appreciations', [HotelAppreciationController::class, 'toggle'])
    ->middleware('throttle:30,1')
    ->name('appreciations.toggle');
Route::post('/api/comments', [HotelAppreciationController::class, 'comment'])
    ->middleware('throttle:8,1')
    ->name('comments.store');

/* App Direction (PWA locale) — login puis dashboard admin.
 * Servie sous /admin-app pour que son périmètre (/admin) ne couvre jamais l'app Restaurant. */
Route::get('/admin-app', function () {
    if (session()->has(\App\Support\HotelExercice::PENDING_KEY)) {
        \App\Support\AdminAccess::refreshSession(request());
    }
    $pendingLogin = session('login_error') || session('login_forgot') || is_array(session('login_otp_pending'))
        || \App\Support\HotelExercice::isPending(request());
    if (session('space_admin') && ! $pendingLogin) {
        return redirect('/admin');
    }

    return response()->view('app.direction')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache');
})->name('app.direction');

Route::get('/app/direction', function (Request $request) {
    $query = $request->getQueryString();

    return redirect('/admin-app'.($query ? '?'.$query : ''));
});

// Pages protégées
$protected = [
    'admin'       => 'admin',
    'facturation' => 'facturation',
    'commercial'  => 'commercial',
];

foreach ($protected as $name => $view) {
    Route::get("/$view", function () use ($name, $view) {
        if (! session("space_$name")) {
            $label = config("admin_spaces.$name.label", $name);

            return redirect()->route('app.direction')
                ->with('login_space', $name)
                ->with('login_error', "Veuillez vous connecter à l'espace $label.");
        }

        if (\App\Support\HotelExercice::expired(request())) {
            return \App\Support\HotelExercice::reconnect(request());
        }

        if (! \App\Support\AdminAccess::staffSessionValid(request())) {
            session()->forget([
                'space_admin', 'space_admin_login', 'space_admin_profil', 'space_admin_nom', 'space_admin_auth',
                'space_facturation', 'space_facturation_login', 'space_commercial', 'space_commercial_login',
                'space_auth_epoch',
            ]);

            return redirect()->route('app.direction')
                ->with('login_space', $name)
                ->with('login_error', 'Votre mot de passe a été modifié. Demandez le nouveau mot de passe à la Direction.');
        }

        if ($name === 'admin') {
            $accessRequest = request();
            \App\Support\AdminAccess::refreshSession($accessRequest);
            // Ouvrir l'administration sans choisir garde l'année en cours pour cette session.
            $accessRequest->session()->forget(\App\Support\HotelExercice::PENDING_KEY);
            abort_unless(
                \App\Support\AdminAccess::canUseAdmin($accessRequest),
                403,
                'Autorisation insuffisante pour ouvrir l’administration.'
            );
        }

        $storedLogin = session("space_{$name}_login");
        if ($name === 'admin' && $storedLogin && strcasecmp($storedLogin, 'khadija@gds.com') === 0) {
            session(['space_admin_login' => config('admin_spaces.admin.login', 'Direction')]);
        }

        return response()->view($view)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    })->name($name);
}
