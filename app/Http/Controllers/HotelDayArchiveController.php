<?php

namespace App\Http\Controllers;

use App\Support\HotelDayArchive;
use App\Support\HotelFicheJournal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HotelDayArchiveController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->assertDeveloper($request);

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'jour' => ['nullable', 'date'],
            'month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'client' => ['nullable', 'string', 'max:80'],
            'responsable' => ['nullable', 'string', 'max:80'],
        ]);

        return response()->json(HotelDayArchive::build(null, $filters))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function capture(Request $request): JsonResponse
    {
        abort_unless($request->session()->get('space_admin'), 403, 'Connexion admin requise.');

        $data = $request->validate([
            'resas' => ['nullable', 'array'],
            'log' => ['nullable', 'array'],
            'statuses' => ['nullable', 'array'],
        ]);

        $login = trim((string) $request->session()->get('space_admin_login', ''));
        $result = HotelFicheJournal::capture([
            'resas' => $data['resas'] ?? [],
            'log' => $data['log'] ?? [],
        ], $login, false);

        return response()->json($result)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    private function assertDeveloper(Request $request): void
    {
        abort_unless($request->session()->get('space_admin'), 403, 'Connexion admin requise.');

        $devLogin = trim((string) config('admin_spaces.developer_login', ''));
        $login = trim((string) $request->session()->get('space_admin_login', ''));
        abort_unless($devLogin !== '' && strcasecmp($login, $devLogin) === 0, 403, 'Fiche Archive réservée au développeur.');
    }
}
