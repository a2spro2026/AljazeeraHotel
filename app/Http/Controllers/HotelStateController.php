<?php

namespace App\Http\Controllers;

use App\Support\AdminAccess;
use App\Support\HotelState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HotelStateController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeSpace($request);

        return response()->json(AdminAccess::filterStatePayload($request, HotelState::loadForClient()))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeSpace($request);

        $patch = $request->input('keys', []);
        if (! is_array($patch)) {
            $patch = [];
        }

        return response()->json(HotelState::savePatch($patch));
    }

    private function authorizeSpace(Request $request): void
    {
        abort_unless($request->session()->get('space_admin'), 403, 'Connexion admin requise.');
    }
}
