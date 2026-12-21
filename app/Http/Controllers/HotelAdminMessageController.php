<?php

namespace App\Http\Controllers;

use App\Support\HotelAdminMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HotelAdminMessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeSpace($request);
        $login = (string) $request->session()->get('space_admin_login', '');

        return response()->json([
            'ok' => true,
            'items' => HotelAdminMessages::listFor($login),
            'unread' => HotelAdminMessages::unreadCount($login),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeDeveloper($request);
        $data = $request->validate([
            'text' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $item = HotelAdminMessages::add(
            trim($data['text']),
            (string) $request->session()->get('space_admin_login', '')
        );

        return response()->json(['ok' => true, 'item' => $item]);
    }

    public function apply(Request $request, string $id): JsonResponse
    {
        $this->authorizeSpace($request);
        $login = (string) $request->session()->get('space_admin_login', '');
        $item = HotelAdminMessages::apply($id, $login);
        abort_unless(is_array($item), 404, 'Message introuvable.');

        return response()->json([
            'ok' => true,
            'unread' => HotelAdminMessages::unreadCount($login),
        ]);
    }

    private function authorizeSpace(Request $request): void
    {
        abort_unless($request->session()->get('space_admin'), 403, 'Connexion admin requise.');
        abort_unless(
            \App\Support\AdminAccess::canReadMenus($request, ['bell-msg']),
            403,
            'Autorisation insuffisante pour les messages admin.'
        );
    }

    private function authorizeDeveloper(Request $request): void
    {
        $this->authorizeSpace($request);
        $devLogin = trim((string) config('admin_spaces.developer_login', ''));
        $login = trim((string) $request->session()->get('space_admin_login', ''));
        abort_unless($devLogin !== '' && strcasecmp($login, $devLogin) === 0, 403, 'Message Admin réservé au développeur.');
    }
}
