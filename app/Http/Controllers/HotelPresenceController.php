<?php

namespace App\Http\Controllers;

use App\Support\HotelPresence;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HotelPresenceController extends Controller
{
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
            'arrivee' => ['required', 'string', 'max:40'],
            'depart' => ['nullable', 'string', 'max:40'],
            'remarque' => ['nullable', 'string', 'max:500'],
            'saisiParLogin' => ['nullable', 'string', 'max:80'],
            'saisiParNom' => ['nullable', 'string', 'max:120'],
        ]);

        $date = (string) $data['date'];
        $arrRaw = trim((string) $data['arrivee']);
        if (preg_match('/^\d{2}:\d{2}$/', $arrRaw)) {
            $arrRaw = $date.' '.$arrRaw;
        }
        $arriveeIso = $this->parseLocalDateTime($arrRaw);
        abort_unless($arriveeIso !== null, 422, 'Heure d\'arrivée invalide.');

        $departIso = null;
        $depRaw = trim((string) ($data['depart'] ?? ''));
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
            $saisiNom !== '' ? $saisiNom : null
        ));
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

            return Carbon::parse($raw, config('app.timezone'))->toIso8601String();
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
        $profil = (string) $request->session()->get('space_admin_profil', '');
        $login = (string) $request->session()->get('space_admin_login', '');
        $devLogin = (string) config('admin_spaces.developer_login', '');
        $ok = $profil === 'Direction'
            || strcasecmp($login, 'Direction') === 0
            || ($devLogin !== '' && strcasecmp($login, $devLogin) === 0);
        abort_unless($ok, 403, 'Réservé à la Direction.');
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
