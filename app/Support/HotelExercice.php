<?php

namespace App\Support;

use Illuminate\Http\Request;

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

    /**
     * À minuit, heure de l'hôtel, une session restée sur l'année qui vient de finir
     * passe à la nouvelle année. Un exercice ancien rouvert ensuite reste choisi.
     */
    public static function roll(Request $request): void
    {
        if (! $request->session()->get('space_admin')) {
            return;
        }

        $current = self::current();
        $seen = (int) $request->session()->get(self::SEEN_KEY, 0);
        $chosen = $request->session()->get(self::SESSION_KEY);
        $chosenYear = is_numeric($chosen) ? (int) $chosen : 0;
        $previous = $seen > 0 ? $seen : $current - 1;
        $crossed = ($seen > 0 && $seen < $current)
            || ($seen === 0 && $chosenYear > 0 && $chosenYear === $current - 1);

        if ($crossed && ($chosenYear === 0 || $chosenYear === $previous)) {
            if (self::hasChoice($request) && in_array($current, self::allowed($request), true)) {
                $request->session()->put(self::SESSION_KEY, $current);
            } else {
                $request->session()->forget(self::SESSION_KEY);
            }
        }

        $request->session()->put(self::SEEN_KEY, $current);
    }

    /** Année affichée : celle choisie à la connexion si elle reste autorisée, sinon l'année en cours. */
    public static function active(Request $request): int
    {
        self::roll($request);
        $value = $request->session()->get(self::SESSION_KEY);

        return self::permits($request, $value) ? (int) $value : self::current();
    }
}
