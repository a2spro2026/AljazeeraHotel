<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exercice (année) choisi à la connexion par la Direction et le développeur.
 * Le personnel reste sur l'année en cours, sauf exercices cochés dans ses autorisations.
 * Filtre d'affichage uniquement : les données restent stockées en entier.
 */
class HotelExercice
{
    public const SESSION_KEY = 'space_admin_exercice';

    public const PENDING_KEY = 'space_admin_exercice_pending';

    public const SEEN_KEY = 'space_admin_exercice_seen';

    public const ROLLOVER_COOKIE = 'aj_year_rollover';

    public const ROLLOVER_SESSION = 'space_year_rollover';

    public const HOTEL_TZ = 'Africa/Casablanca';

    public const AUTH_PREFIX = 'exercice-';

    public const FIRST_YEAR = 2026;

    public static function clock(): \Carbon\CarbonInterface
    {
        return now(self::HOTEL_TZ);
    }

    public static function current(): int
    {
        return max(self::FIRST_YEAR, (int) self::clock()->year);
    }

    /** @return list<int> */
    public static function years(): array
    {
        // L'exercice suivant est proposé dès décembre.
        $last = self::current() + ((int) self::clock()->month === 12 ? 1 : 0);

        return range($last, self::FIRST_YEAR);
    }

    public static function normalize(mixed $value): int
    {
        $year = is_scalar($value) && ctype_digit((string) $value) ? (int) $value : 0;

        return in_array($year, self::years(), true) ? $year : self::current();
    }

    public static function canChoose(Request $request): bool
    {
        $login = trim((string) $request->session()->get('space_admin_login', ''));
        $profil = trim((string) $request->session()->get('space_admin_profil', ''));
        $dev = trim((string) config('admin_spaces.developer_login', ''));

        if ($login === '') {
            return false;
        }
        if ($dev !== '' && strcasecmp($login, $dev) === 0) {
            return true;
        }
        if ($profil !== '') {
            return strcasecmp($profil, 'Direction') === 0;
        }

        $direction = trim((string) config('admin_spaces.admin.login', ''));

        return strcasecmp($login, 'Direction') === 0
            || strcasecmp($login, 'khadija@gds.com') === 0
            || ($direction !== '' && strcasecmp($login, $direction) === 0);
    }

    public static function isAuthKey(mixed $key): bool
    {
        return is_string($key) && preg_match('/^'.self::AUTH_PREFIX.'\d{4}$/', $key) === 1;
    }

    /** @return list<int> Années ouvertes à l'utilisateur connecté. */
    public static function allowed(Request $request): array
    {
        if (self::canChoose($request)) {
            return self::years();
        }

        $auth = $request->session()->get('space_admin_auth');
        $auth = is_array($auth) ? $auth : [];

        return array_values(array_filter(self::years(), function (int $year) use ($auth) {
            $row = $auth[self::AUTH_PREFIX.$year] ?? null;

            return $year === self::current() || (is_array($row) && ! empty($row['voir']));
        }));
    }

    public static function hasChoice(Request $request): bool
    {
        return self::canChoose($request) || count(self::allowed($request)) > 1;
    }

    private static function permits(Request $request, mixed $value): bool
    {
        return is_scalar($value) && ctype_digit((string) $value)
            && in_array((int) $value, self::allowed($request), true);
    }

    public static function remember(Request $request, mixed $value): void
    {
        $request->session()->forget([self::SESSION_KEY, self::PENDING_KEY]);
        $request->session()->put(self::SEEN_KEY, self::current());
        if (! self::hasChoice($request)) {
            return;
        }
        $request->session()->put(
            self::SESSION_KEY,
            self::permits($request, $value) ? (int) $value : self::current()
        );
    }

    /** Après connexion du personnel : propose le choix une seule fois si aucun exercice autorisé n'a été transmis. */
    public static function askIfNeeded(Request $request, mixed $value, string $target, string $welcome): bool
    {
        self::remember($request, $value);
        if (self::canChoose($request) || ! self::hasChoice($request) || self::permits($request, $value)
            || ! AdminAccess::canUseAdmin($request)) {
            return false;
        }
        $request->session()->put(self::PENDING_KEY, ['target' => $target, 'welcome' => $welcome]);

        return true;
    }

    public static function isPending(Request $request): bool
    {
        return $request->session()->get('space_admin')
            && is_array($request->session()->get(self::PENDING_KEY))
            && self::hasChoice($request);
    }

    public static function confirm(Request $request, mixed $value): string
    {
        $pending = $request->session()->get(self::PENDING_KEY);
        if (! self::isPending($request)) {
            $request->session()->forget(self::PENDING_KEY);

            return '/admin';
        }
        self::remember($request, $value);
        if (filled($pending['welcome'] ?? null)) {
            $request->session()->flash('staff_welcome', $pending['welcome']);
        }

        return (string) ($pending['target'] ?? '/admin');
    }

    /**
     * Seuls la Direction et le développeur modifient les exercices autorisés.
     *
     * @param  array<string,mixed>  $auth
     * @return array<string,mixed>
     */
    public static function guardGrants(Request $request, array $auth, mixed $existing): array
    {
        if (self::canChoose($request)) {
            return $auth;
        }
        $auth = array_filter($auth, fn ($key) => ! self::isAuthKey($key), ARRAY_FILTER_USE_KEY);
        foreach (is_array($existing) ? $existing : [] as $key => $row) {
            if (self::isAuthKey($key)) {
                $auth[$key] = $row;
            }
        }

        return $auth;
    }

    /** Session encore ouverte alors que l'année de l'hôtel a changé à minuit. */
    public static function expired(Request $request): bool
    {
        if (! $request->session()->get('space_admin')
            && ! $request->session()->get('space_facturation')
            && ! $request->session()->get('space_commercial')) {
            return false;
        }

        $current = self::current();
        $seen = (int) $request->session()->get(self::SEEN_KEY, 0);
        $chosen = $request->session()->get(self::SESSION_KEY);
        $chosenYear = is_numeric($chosen) ? (int) $chosen : 0;

        return ($seen > 0 && $seen < $current)
            || ($seen === 0 && $chosenYear > 0 && $chosenYear < $current);
    }

    public static function reconnectMessage(): string
    {
        return 'L\'exercice '.self::current().' commence. Reconnectez-vous.';
    }

    public static function reconnect(Request $request): RedirectResponse|Response
    {
        $year = (string) self::current();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put(self::ROLLOVER_SESSION, self::current());
        cookie()->queue(cookie(self::ROLLOVER_COOKIE, $year, 180));

        if ($request->expectsJson() || str_starts_with('/'.ltrim($request->path(), '/'), '/admin/api/')) {
            return response()->json([
                'ok' => false,
                'reconnect' => true,
                'message' => self::reconnectMessage(),
            ], 401)->withCookie(cookie(self::ROLLOVER_COOKIE, $year, 180));
        }

        return redirect()->route('app.direction')
            ->with('login_error', self::reconnectMessage())
            ->withCookie(cookie(self::ROLLOVER_COOKIE, $year, 180));
    }

    public static function welcome(Request $request, string $normal): string
    {
        $flag = (int) $request->session()->pull(self::ROLLOVER_SESSION, 0);
        $cookieYear = (int) $request->cookie(self::ROLLOVER_COOKIE, 0);
        if ($flag === self::current() || $cookieYear === self::current()) {
            cookie()->queue(cookie()->forget(self::ROLLOVER_COOKIE));

            return StaffWelcome::newYearMessage(self::current());
        }

        return $normal;
    }

    /**
     * À minuit, heure de l'hôtel, une session restée sur l'année qui vient de finir
     * doit se reconnecter. Un exercice ancien rouvert ensuite reste choisi.
     */
    public static function roll(Request $request): void
    {
        if (! $request->session()->get('space_admin')) {
            return;
        }

        $request->session()->put(self::SEEN_KEY, self::current());
    }

    /** Année affichée : celle choisie à la connexion si elle reste autorisée, sinon l'année en cours. */
    public static function active(Request $request): int
    {
        self::roll($request);
        $value = $request->session()->get(self::SESSION_KEY);

        return self::permits($request, $value) ? (int) $value : self::current();
    }
}
