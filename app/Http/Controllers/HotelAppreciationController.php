<?php

namespace App\Http\Controllers;

use App\Support\HotelAppreciations;
use App\Support\HotelState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HotelAppreciationController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(HotelAppreciations::publicPayload())
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function toggle(Request $request): JsonResponse
    {
        $data = $request->validate([
            'num' => ['required', 'string', 'max:20'],
            'visitor' => ['required', 'string', 'min:8', 'max:80'],
        ]);

        $num = trim($data['num']);
        abort_unless(preg_match('/^[A-Za-z0-9_-]+$/', $num) === 1, 422, 'Chambre invalide.');
        abort_unless($this->roomExists($num), 404, 'Chambre introuvable.');

        $result = HotelAppreciations::toggle($num, $data['visitor']);

        return response()->json([
            'ok' => true,
            ...$result,
        ]);
    }

    public function comment(Request $request): JsonResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'min:3', 'max:280'],
            'nom' => ['nullable', 'string', 'max:40'],
            'channel' => ['nullable', 'string', 'in:site,whatsapp,instagram,sms'],
            'num' => ['nullable', 'string', 'max:20'],
        ]);

        $text = trim(strip_tags($data['text']));
        $nom = trim(strip_tags((string) ($data['nom'] ?? '')));
        abort_if($text === '', 422, 'Commentaire vide.');

        $num = trim((string) ($data['num'] ?? ''));
        if ($num !== '' && ! $this->roomExists($num)) {
            $num = '';
        }

        $item = HotelAppreciations::addComment([
            'text' => $text,
            'nom' => $nom,
            'channel' => $data['channel'] ?? 'site',
            'num' => $num,
        ]);

        return response()->json([
            'ok' => true,
            'item' => $item,
            'comments' => HotelAppreciations::publicPayload()['comments'],
        ], 201);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        abort_unless($request->session()->get('space_admin'), 403, 'Connexion admin requise.');

        return response()->json(HotelAppreciations::adminPayload())
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    private function roomExists(string $num): bool
    {
        foreach (HotelState::publicRooms() as $room) {
            if ((string) ($room['num'] ?? '') === $num) {
                return true;
            }
        }

        return false;
    }
}
