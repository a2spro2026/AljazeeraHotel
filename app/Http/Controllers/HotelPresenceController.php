<?php

namespace App\Http\Controllers;

use App\Support\HotelPresence;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HotelPresenceController extends Controller
{
    /** Fuseau horaire de l'hôtel (Laâyoune / Maroc : gère UTC+1 et Ramadan automatiquement). */
    private const HOTEL_TZ = 'Africa/Casablanca';

    public function index(Request $request): JsonResponse
    {
        $this->authorizeSpace($request);

        return response()->json(HotelPresence::purgeLoginSources());
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $this->authorizeSpace($request);
        // Plus de pointage automatique via connexion / activité admin
        return response()->json(HotelPresence::load());
    }

    public function pointage(Request $request): JsonResponse
    {
        $this->authorizePointage($request);

        $data = $request->validate([
            'peId' => ['required', 'string', 'max:40'],
            'nom' => ['required', 'string', 'max:120'],
            'date' => ['required', 'date_format:Y-m-d'],
            'statut' => ['nullable', 'string', 'in:'.implode(',', HotelPresence::STATUTS)],
            'arrivee' => ['nullable', 'string', 'max:40'],
            'depart' => ['nullable', 'string', 'max:40'],
            'remarque' => ['nullable', 'string', 'max:500'],
            'saisiParLogin' => ['nullable', 'string', 'max:80'],
            'saisiParNom' => ['nullable', 'string', 'max:120'],
        ]);

        $date = (string) $data['date'];
        abort_if(
            HotelPresence::isClosed($date) && ! $this->isDirection($request),
            423,
            'Journée clôturée : seule la Direction peut corriger cette feuille.'
        );
        $statut = (string) ($data['statut'] ?? 'present');
        $travail = in_array($statut, HotelPresence::STATUTS_TRAVAIL, true);

        $arriveeIso = null;
        $arrRaw = trim((string) ($data['arrivee'] ?? ''));
        if ($travail) {
            abort_unless($arrRaw !== '', 422, 'Heure d\'arrivée obligatoire.');
            if (preg_match('/^\d{2}:\d{2}$/', $arrRaw)) {
                $arrRaw = $date.' '.$arrRaw;
            }
            $arriveeIso = $this->parseLocalDateTime($arrRaw);
            abort_unless($arriveeIso !== null, 422, 'Heure d\'arrivée invalide.');
        }

        $departIso = null;
        $depRaw = $travail ? trim((string) ($data['depart'] ?? '')) : '';
        if ($depRaw !== '') {
            if (preg_match('/^\d{2}:\d{2}$/', $depRaw)) {
                $depRaw = $date.' '.$depRaw;
            }
            $departIso = $this->parseLocalDateTime($depRaw);
            abort_unless($departIso !== null, 422, 'Heure de départ invalide.');
        }

        [$saisiLogin, $saisiNom] = $this->resolveSaisiPar($request, $data);

        return response()->json(HotelPresence::upsertPointage(
            (string) $data['peId'],
            (string) $data['nom'],
            $date,
            $arriveeIso,
            $departIso,
            isset($data['remarque']) ? (string) $data['remarque'] : null,
            $saisiLogin !== '' ? $saisiLogin : null,
            $saisiNom !== '' ? $saisiNom : null,
            $statut
        ));
    }

    public function vu(Request $request): JsonResponse
    {
        $this->authorizeDirection($request);
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

        return response()->json(HotelPresence::markSeen($data['date']));
    }

    public function cloture(Request $request): JsonResponse
    {
        $this->authorizePointage($request);

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'peIds' => ['present', 'array', 'max:500'],
            'peIds.*' => ['string', 'max:40'],
        ]);
        abort_if(HotelPresence::isClosed($data['date']), 409, 'Cette journée est déjà clôturée.');

        [$login, $nom] = $this->resolveSaisiPar($request, []);
        $result = HotelPresence::closeDay($data['date'], $data['peIds'], $login, $nom);
        if (! $result['ok']) {
            return response()->json([
                'message' => 'Il reste du personnel non pointé.',
                'missing' => $result['missing'],
            ], 422);
        }

        return response()->json($result['data']);
    }

    public function update(Request $request): JsonResponse
    {
        $this->authorizeDirection($request);

        $data = $request->validate([
            'id' => ['required', 'string', 'max:120'],
            'arrivee' => ['required', 'string', 'max:40'],
            'depart' => ['nullable', 'string', 'max:40'],
            'clear_depart' => ['nullable', 'boolean'],
        ]);

        $arriveeIso = $this->parseLocalDateTime($data['arrivee']);
        abort_unless($arriveeIso !== null, 422, 'Heure d\'arrivée invalide.');

        $departMode = 'keep';
        $departIso = null;
        if ((bool) ($data['clear_depart'] ?? false)) {
            $departMode = 'clear';
        } elseif (array_key_exists('depart', $data)) {
            $rawDep = trim((string) ($data['depart'] ?? ''));
            if ($rawDep === '') {
                $departMode = 'clear';
            } else {
                $departIso = $this->parseLocalDateTime($rawDep);
                abort_unless($departIso !== null, 422, 'Heure de départ invalide.');
                $departMode = 'set';
            }
        }

        return response()->json(HotelPresence::updateEntry(
            (string) $data['id'],
            $arriveeIso,
            $departIso,
            $departMode
        ));
    }

    /** Qui a rempli le pointage : session admin, sinon payload client, sinon fiche utilisateur. */
    private function resolveSaisiPar(Request $request, array $data): array
    {
        $login = trim((string) $request->session()->get('space_admin_login', ''));
        if (\App\Support\DeveloperMask::isDeveloper($login)) {
            return [\App\Support\DeveloperMask::ALIAS, \App\Support\DeveloperMask::ALIAS];
        }
        $nom = trim((string) $request->session()->get('space_admin_nom', ''));
        if ($login === '') {
            $login = trim((string) ($data['saisiParLogin'] ?? ''));
        }
        if ($nom === '') {
            $nom = trim((string) ($data['saisiParNom'] ?? ''));
        }
        if (($login !== '' && $nom === '') || ($login !== '' && strcasecmp($nom, $login) === 0)) {
            $user = \App\Models\HotelUser::query()
                ->whereRaw('LOWER(login) = ?', [mb_strtolower($login)])
                ->first();
            if ($user && trim((string) $user->nom) !== '') {
                $nom = trim((string) $user->nom);
            }
        }
        if ($nom === '') {
            $nom = $login;
        }

        return [$login, $nom];
    }

    private function parseLocalDateTime(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        try {
            // Accepte "Y-m-d H:i", "Y-m-d\TH:i", ISO complet
            if (preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}$/', $raw)) {
                $raw = str_replace('T', ' ', $raw).':00';
            }
            if (preg_match('/(Z|[+-]\d{2}:?\d{2})$/i', $raw)) {
                return Carbon::parse($raw)->setTimezone(self::HOTEL_TZ)->toIso8601String();
            }

            return Carbon::parse($raw, self::HOTEL_TZ)->toIso8601String();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function authorizeSpace(Request $request): void
    {
        abort_unless($request->session()->get('space_admin'), 403, 'Connexion admin requise.');
    }

    private function authorizeDirection(Request $request): void
    {
        $this->authorizeSpace($request);
        abort_unless($this->isDirection($request), 403, 'Réservé à la Direction.');
    }

    private function isDirection(Request $request): bool
    {
        $profil = (string) $request->session()->get('space_admin_profil', '');
        $login = (string) $request->session()->get('space_admin_login', '');
        $devLogin = (string) config('admin_spaces.developer_login', '');

        return $profil === 'Direction'
            || strcasecmp($login, 'Direction') === 0
            || ($devLogin !== '' && strcasecmp($login, $devLogin) === 0);
    }

    /** Direction / accès total, ou droit saisir/modifier sur pers-pointage. */
    private function authorizePointage(Request $request): void
    {
        $this->authorizeSpace($request);
        $profil = (string) $request->session()->get('space_admin_profil', '');
        $login = (string) $request->session()->get('space_admin_login', '');
        $devLogin = (string) config('admin_spaces.developer_login', '');
        if ($profil === 'Direction'
            || strcasecmp($login, 'Direction') === 0
            || ($devLogin !== '' && strcasecmp($login, $devLogin) === 0)) {
            return;
        }
        $auth = $request->session()->get('space_admin_auth');
        if ($auth === null) {
            return;
        }
        $row = is_array($auth) ? ($auth['pers-pointage'] ?? null) : null;
        $ok = is_array($row) && (
            ! empty($row['saisir'])
            || ! empty($row['modifier'])
        );
        abort_unless($ok, 403, 'Pointage non autorisé pour ce compte.');
    }
}
