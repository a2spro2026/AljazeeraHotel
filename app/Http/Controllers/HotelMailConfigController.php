<?php

namespace App\Http\Controllers;

use App\Support\AdminAccess;
use App\Support\HotelMailConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class HotelMailConfigController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $this->authorizeDirection($request);

        return response()->json(['mail' => HotelMailConfig::publicSettings()]);
    }

    public function update(Request $request): JsonResponse
    {
        $this->authorizeDirection($request);

        $enabled = $request->boolean('enabled');
        $data = $request->validate([
            'enabled' => ['sometimes', 'boolean'],
            'host' => [$enabled ? 'required' : 'nullable', 'string', 'max:160'],
            'port' => [$enabled ? 'required' : 'nullable', 'integer', 'min:1', 'max:65535'],
            'encryption' => ['required', 'in:tls,ssl,none'],
            'username' => ['nullable', 'string', 'max:160'],
            'password' => ['nullable', 'string', 'max:200'],
            'from_address' => [$enabled ? 'required' : 'nullable', 'email', 'max:160'],
            'from_name' => ['nullable', 'string', 'max:120'],
        ], [
            'host.required' => 'Indiquez le serveur d’envoi.',
            'port.required' => 'Indiquez le port.',
            'from_address.required' => 'Indiquez l’adresse d’expédition.',
            'from_address.email' => 'L’adresse d’expédition n’est pas valide.',
        ]);

        if ($enabled && blank($data['password'] ?? null) && ! HotelMailConfig::publicSettings()['password_set']) {
            return response()->json(['message' => 'Indiquez le mot de passe d’envoi.', 'errors' => ['password' => ['Indiquez le mot de passe d’envoi.']]], 422);
        }

        HotelMailConfig::save($data + ['enabled' => $enabled]);

        return response()->json([
            'mail' => HotelMailConfig::publicSettings(),
            'message' => 'Configuration d’envoi enregistrée.',
        ]);
    }

    public function test(Request $request): JsonResponse
    {
        $this->authorizeDirection($request);

        $data = $request->validate([
            'email' => ['required', 'email', 'max:160'],
        ], [
            'email.required' => 'Indiquez l’e-mail qui doit recevoir l’essai.',
            'email.email' => 'L’e-mail d’essai n’est pas valide.',
        ]);

        HotelMailConfig::apply();
        if (! HotelMailConfig::ready()) {
            return response()->json(['message' => 'Enregistrez d’abord une configuration d’envoi complète.'], 422);
        }

        try {
            Mail::raw('Ceci est un e-mail d’essai d’Al Jazeera Hotel. L’envoi est configuré.', function ($message) use ($data) {
                $message->to($data['email'])->subject('Essai d’envoi — Al Jazeera Hotel');
            });
        } catch (\Throwable) {
            return response()->json(['message' => 'L’e-mail d’essai n’a pas pu partir. Vérifiez le serveur, le port et le mot de passe.'], 422);
        }

        return response()->json(['message' => 'E-mail d’essai envoyé à '.$data['email'].'.']);
    }

    private function authorizeDirection(Request $request): void
    {
        abort_unless(AdminAccess::canSendStaffPassword($request), 403, 'Configuration d’envoi réservée à la Direction.');
    }
}
