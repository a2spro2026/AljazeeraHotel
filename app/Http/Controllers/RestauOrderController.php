<?php

namespace App\Http\Controllers;

use App\Support\AdminAccess;
use App\Support\RestauOrders;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RestauOrderController extends Controller
{
    /** Commande envoyée depuis l'application Restau-Aljazeera. */
    public function store(Request $request): JsonResponse
    {
        if (trim((string) $request->input('website', '')) !== '') {
            return response()->json(['ok' => true, 'num' => '—'], 201);
        }

        $data = $request->validate([
            'nom' => ['required', 'string', 'min:2', 'max:120'],
            'tel' => ['required', 'string', 'max:30', 'regex:/^[0-9+().\s-]{6,30}$/'],
            'mode' => ['required', Rule::in(array_keys(RestauOrders::MODES))],
            'lieu' => [Rule::requiredIf(fn () => in_array($request->input('mode'), ['sur_place', 'chambre'], true)), 'nullable', 'string', 'max:20'],
            'note' => ['nullable', 'string', 'max:500'],
            'optin' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1', 'max:40'],
            'items.*.id' => ['required', 'string', 'regex:/^RP\d+$/'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:20'],
        ], [
            'nom.required' => 'Indiquez votre nom.',
            'tel.required' => 'Indiquez votre téléphone.',
            'tel.regex' => 'Numéro de téléphone invalide.',
            'lieu.required' => 'Indiquez le numéro de table ou de chambre.',
            'items.required' => 'Votre panier est vide.',
        ]);

        $order = RestauOrders::add(
            [
                'nom' => trim(strip_tags($data['nom'])),
                'tel' => trim($data['tel']),
                'mode' => $data['mode'],
                'lieu' => trim(strip_tags((string) ($data['lieu'] ?? ''))),
                'note' => trim(strip_tags((string) ($data['note'] ?? ''))),
                'optin' => (bool) ($data['optin'] ?? false),
            ],
            $data['items']
        );

        if (! $order) {
            return response()->json(['message' => 'Ces plats ne sont plus disponibles. Actualisez la carte.'], 422);
        }

        return response()->json([
            'ok' => true,
            'num' => $order['num'],
            'total' => $order['total'],
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorizeSpace($request);

        return response()->json([
            'items' => RestauOrders::all(),
            'unread' => RestauOrders::unreadCount(),
        ]);
    }

    public function markRead(Request $request): JsonResponse
    {
        $this->authorizeSpace($request);
        $data = $request->validate([
            'ids' => ['nullable', 'array'],
            'ids.*' => ['string'],
        ]);
        RestauOrders::markRead($data['ids'] ?? null);

        return response()->json(['ok' => true, 'unread' => RestauOrders::unreadCount()]);
    }

    public function status(Request $request): JsonResponse
    {
        $this->authorizeSpace($request);
        $data = $request->validate([
            'id' => ['required', 'string'],
            'status' => ['required', Rule::in(RestauOrders::STATUSES)],
        ]);
        $order = RestauOrders::setStatus($data['id'], $data['status'], (string) $request->session()->get('space_admin_login', ''));
        abort_unless($order, 404, 'Commande introuvable.');

        return response()->json(['ok' => true, 'item' => $order, 'unread' => RestauOrders::unreadCount()]);
    }

    public function remove(Request $request): JsonResponse
    {
        $this->authorizeSpace($request);
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['string'],
        ]);
        RestauOrders::remove($data['ids']);

        return response()->json(['ok' => true, 'unread' => RestauOrders::unreadCount()]);
    }

    /** Historique complet (sous-menu Cmd App). */
    public function history(Request $request): JsonResponse
    {
        $this->authorizeCmd($request);
        $f = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(RestauOrders::STATUSES)],
            'mode' => ['nullable', Rule::in(array_keys(RestauOrders::MODES))],
            'q' => ['nullable', 'string', 'max:60'],
        ]);

        return response()->json(RestauOrders::history($f));
    }

    public function clients(Request $request): JsonResponse
    {
        $this->authorizeCmd($request);

        return response()->json(['items' => RestauOrders::clients()]);
    }

    public function stats(Request $request): JsonResponse
    {
        $this->authorizeCmd($request);
        $data = $request->validate(['year' => ['nullable', 'integer', 'min:2020', 'max:2100']]);
        $year = (int) ($data['year'] ?? 0);

        return response()->json(RestauOrders::stats($year ?: (int) now()->year));
    }

    /** Le client ne veut plus recevoir d'offres. */
    public function optout(Request $request): JsonResponse
    {
        $this->authorizeCmd($request);
        $data = $request->validate(['key' => ['required', 'string', 'regex:/^\d{4,20}$/']]);

        return response()->json(['ok' => true, 'updated' => RestauOrders::optout($data['key'])]);
    }

    private function authorizeSpace(Request $request): void
    {
        abort_unless($request->session()->get('space_admin'), 403, 'Connexion admin requise.');
        abort_unless(
            AdminAccess::canReadMenus($request, ['bell-restau', 'restau-carte', 'restau-cmd']),
            403,
            'Autorisation insuffisante pour les commandes restaurant.'
        );
    }

    private function authorizeCmd(Request $request): void
    {
        abort_unless($request->session()->get('space_admin'), 403, 'Connexion admin requise.');
        abort_unless(
            AdminAccess::canReadMenus($request, ['restau-cmd']),
            403,
            'Autorisation insuffisante pour l’historique des commandes.'
        );
    }
}
