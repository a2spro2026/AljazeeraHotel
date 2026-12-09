<?php

namespace App\Http\Controllers;

use App\Support\HotelPresence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HotelPresenceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeSpace($request);

        return response()->json(HotelPresence::load());
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $this->authorizeSpace($request);
        $login = (string) $request->session()->get('space_admin_login', '');
        $nom = (string) $request->session()->get('space_admin_nom', $login);

        return response()->json(HotelPresence::heartbeat($login, $nom ?: null));
    }

    private function authorizeSpace(Request $request): void
    {
        abort_unless($request->session()->get('space_admin'), 403, 'Connexion admin requise.');
    }
}
