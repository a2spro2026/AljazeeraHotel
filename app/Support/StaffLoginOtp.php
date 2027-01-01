<?php

namespace App\Support;

use App\Mail\LoginCodeMail;
use App\Models\HotelUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class StaffLoginOtp
{
    public const TTL_SECONDS = 600;

    public const MAX_ATTEMPTS = 5;

    public static function required(HotelUser $user): bool
    {
        return false;
    }

    public static function maskEmail(string $email): string
    {
        $email = trim($email);
        $at = strpos($email, '@');
        if ($at === false || $at < 1) {
            return '***';
        }

        return substr($email, 0, 1).'***'.substr($email, $at);
    }

    /** @param  array{space:string,gate:string,app_redirect:string}  $context */
    public static function begin(Request $request, HotelUser $user, array $context): RedirectResponse
    {
        $email = trim((string) $user->email);
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->route('app.direction')
                ->with('login_space', $context['space'])
                ->with('login_error', 'Aucun e-mail n’est enregistré sur ce compte. Demandez à la Direction de l’ajouter avant de vous connecter.');
        }

        self::issue($request, $user, $email, $context);

        return redirect()->route('app.direction')
            ->with('login_space', $context['space'])
            ->with('login_otp', true);
    }

    /** @param  array{space:string,gate:string,app_redirect:string}  $context */
    public static function issue(Request $request, HotelUser $user, string $email, array $context): void
    {
        $code = (string) random_int(100000, 999999);

        $request->session()->put('login_otp_pending', [
            'user_id' => $user->id,
            'space' => $context['space'],
            'gate' => $context['gate'],
            'app_redirect' => $context['app_redirect'],
            'hash' => Hash::make($code),
            'expires' => time() + self::TTL_SECONDS,
            'attempts' => 0,
            'email_mask' => self::maskEmail($email),
            'nom' => (string) $user->nom,
        ]);

        if (app()->environment(['local', 'testing'])) {
            $request->session()->put('login_otp_preview', $code);
        }

        Mail::to($email)->send(new LoginCodeMail((string) $user->nom, $code));
    }

    public static function verify(Request $request, string $code): RedirectResponse
    {
        $pending = $request->session()->get('login_otp_pending');
        if (! is_array($pending)) {
            return redirect()->route('app.direction')
                ->with('login_error', 'La demande de code a expiré. Reconnectez-vous.');
        }

        $space = (string) ($pending['space'] ?? 'admin');

        if ((int) ($pending['expires'] ?? 0) < time()) {
            self::clear($request);

            return redirect()->route('app.direction')
                ->with('login_space', $space)
                ->with('login_error', 'Le code a expiré. Reconnectez-vous pour en recevoir un nouveau.');
        }

        $attempts = (int) ($pending['attempts'] ?? 0) + 1;
        $pending['attempts'] = $attempts;
        $request->session()->put('login_otp_pending', $pending);

        if (! Hash::check($code, (string) ($pending['hash'] ?? ''))) {
            if ($attempts >= self::MAX_ATTEMPTS) {
                self::clear($request);

                return redirect()->route('app.direction')
                    ->with('login_space', $space)
                    ->with('login_error', 'Trop d’essais. Reconnectez-vous pour recevoir un nouveau code.');
            }

            return redirect()->route('app.direction')
                ->with('login_space', $space)
                ->with('login_otp', true)
                ->with('login_error', 'Code incorrect. Il reste '.(self::MAX_ATTEMPTS - $attempts).' essai(s).');
        }

        $user = HotelUser::find($pending['user_id'] ?? 0);
        if (! $user) {
            self::clear($request);

            return redirect()->route('app.direction')
                ->with('login_error', 'Compte introuvable. Reconnectez-vous.');
        }

        $redirect = (string) ($pending['app_redirect'] ?? '');
        $gate = (string) ($pending['gate'] ?? 'admin');
        $space = (string) ($pending['space'] ?? 'admin');
        self::clear($request);

        return self::finishUser($request, $user, $space, $gate, $redirect);
    }

    public static function resend(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('login_otp_pending');
        if (! is_array($pending)) {
            return redirect()->route('app.direction')
                ->with('login_error', 'La demande de code a expiré. Reconnectez-vous.');
        }

        $user = HotelUser::find($pending['user_id'] ?? 0);
        $email = trim((string) ($user?->email ?? ''));
        if (! $user || $email === '') {
            self::clear($request);

            return redirect()->route('app.direction')
                ->with('login_error', 'Impossible de renvoyer le code. Reconnectez-vous.');
        }

        self::issue($request, $user, $email, [
            'space' => (string) ($pending['space'] ?? 'admin'),
            'gate' => (string) ($pending['gate'] ?? 'admin'),
            'app_redirect' => (string) ($pending['app_redirect'] ?? ''),
        ]);

        return redirect()->route('app.direction')
            ->with('login_space', $pending['space'] ?? 'admin')
            ->with('login_otp', true)
            ->with('login_notice', 'Un nouveau code vient d’être envoyé.');
    }

    public static function finishUser(Request $request, HotelUser $user, string $space, string $gate, string $appRedirect): RedirectResponse
    {
        $request->session()->regenerate();
        $request->session()->put('space_admin', true);
        $request->session()->put('space_admin_login', $user->login);
        $request->session()->put('space_auth_epoch', max(1, (int) $user->auth_epoch));
        $request->session()->put('space_admin_profil', $user->profil);
        $request->session()->put('space_admin_nom', $user->nom);
        $request->session()->put('space_admin_code', (string) $user->code);
        HotelPresence::autoArrivee((string) $user->login, (string) $user->nom, (string) $user->code);
        if ($gate !== 'admin') {
            $request->session()->put("space_$gate", true);
        }

        $authMatrix = $user->autorisations;
        $hasAuthMatrix = is_array($authMatrix) && $authMatrix !== [];
        $managerProfil = in_array($user->profil, ['Direction', 'Administration'], true);
        $request->session()->put(
            'space_admin_auth',
            ($managerProfil && ! $hasAuthMatrix) ? null : ($authMatrix ?? [])
        );
        $welcome = HotelExercice::welcome($request, (string) StaffWelcome::accessMessage(
            DeveloperMask::isDeveloper($user->login) ? '' : (string) $user->nom,
            (string) $user->profil
        ));
        $route = config('admin_spaces.'.$space.'.route') ?? 'admin';
        $route = is_string($route) ? $route : 'admin';
        $direct = in_array($appRedirect, ['/app/direction', '/admin-app', '/admin'], true);

        if ($direct || $route === 'admin') {
            if (HotelExercice::askIfNeeded($request, $request->input('exercice'), '/admin', $welcome)) {
                return redirect()->route('app.direction');
            }
        } else {
            HotelExercice::remember($request, $request->input('exercice'));
        }

        $request->session()->flash('staff_welcome', $welcome);

        return $direct ? redirect('/admin') : redirect()->route($route);
    }

    public static function clear(Request $request): void
    {
        $request->session()->forget(['login_otp_pending', 'login_otp_preview']);
    }
}
