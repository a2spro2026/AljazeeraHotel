<?php

namespace App\Http\Controllers;

use App\Support\AdminAccess;
use App\Support\HotelFicheJournal;
use App\Support\HotelReservations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HotelReservationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeSpace($request);
        abort_unless(
            AdminAccess::canReadMenus($request, AdminAccess::RESERVATION_MENUS),
            403,
            'Autorisation insuffisante pour consulter les réservations.'
        );

        return response()->json(HotelReservations::loadForClient())
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeSpace($request);

        $data = $request->validate([
            'resas' => ['nullable', 'array'],
            'log' => ['nullable', 'array'],
            'statuses' => ['nullable', 'array'],
        ]);

        $saved = HotelReservations::save([
            'resas' => $data['resas'] ?? [],
            'log' => $data['log'] ?? [],
            'statuses' => $data['statuses'] ?? [],
        ]);

        HotelFicheJournal::capture([
            'resas' => $data['resas'] ?? [],
            'log' => $data['log'] ?? [],
        ], trim((string) $request->session()->get('space_admin_login', '')), true);

        return response()->json($saved);
    }

    private function authorizeSpace(Request $request): void
    {
        abort_unless($request->session()->get('space_admin'), 403, 'Connexion admin requise.');
    }
}
