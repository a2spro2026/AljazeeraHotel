<?php

namespace App\Http\Controllers;

use App\Mail\DirectionPasswordMail;
use App\Models\HotelPasswordRequest;
use App\Models\HotelUser;
use App\Support\AdminAccess;
use App\Support\HotelAdminMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class HotelPasswordRequestController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:160'],
        ], [
            'email.required' => 'Indiquez votre e-mail.',
            'email.email' => 'L’e-mail n’est pas valide.',
        ]);

        $notice = 'Si cet e-mail est enregistré, la Direction a été prévenue. Le nouveau mot de passe vous sera envoyé par la Direction. Saisissez-le ensuite dans Mot de passe pour vous connecter.';

        if (! Schema::hasTable('hotel_password_requests') || ! Schema::hasTable('hotel_users')) {
            return redirect()->route('app.direction')
                ->with('login_forgot', true)
                ->with('login_notice', $notice);
        }

        $email = mb_strtolower(trim($data['email']));
        $user = HotelUser::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if ($user) {
            HotelPasswordRequest::query()->updateOrCreate(
                ['hotel_user_id' => $user->id, 'status' => 'pending'],
                ['email' => $email]
            );

            HotelAdminMessages::add(
                'Mot de passe oublié : '.$user->nom.' ('.$user->login.') demande un nouveau mot de passe. Envoyez-le depuis Utilisateurs.',
                $user->nom
            );
        }

        return redirect()->route('app.direction')
            ->with('login_forgot', true)
            ->with('login_notice', $notice);
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorizeDirection($request);

        $items = HotelPasswordRequest::query()
            ->with('user')
            ->where('status', 'pending')
            ->orderBy('id')
            ->get()
            ->map(fn (HotelPasswordRequest $row) => [
                'id' => $row->id,
                'nom' => $row->user?->nom,
                'login' => $row->user?->login,
                'profil' => $row->user?->profil,
                'email' => $row->email,
                'asked_at' => $row->created_at?->format('d/m/Y H:i'),
            ])
            ->values();

        return response()->json(['requests' => $items]);
    }

    public function send(Request $request, int $id): JsonResponse
    {
        $this->authorizeDirection($request);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:10', 'max:100', 'regex:/^(?=.*\p{L})(?=.*\d).+$/u'],
        ], [
            'password.required' => 'Saisissez le nouveau mot de passe.',
            'password.min' => 'Le mot de passe doit contenir au moins 10 caractères.',
            'password.regex' => 'Le mot de passe doit contenir au moins une lettre et un chiffre.',
        ]);

        $row = HotelPasswordRequest::query()->with('user')->where('status', 'pending')->findOrFail($id);
        $user = $row->user;
        abort_unless($user, 422, 'Compte introuvable.');

        $email = trim((string) $user->email);
        abort_if($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL), 422, 'Ce compte n’a pas d’e-mail. Ajoutez-le sur la fiche avant l’envoi.');

        $password = trim($data['password']);
        $user->password = $password;
        if (Schema::hasColumn('hotel_users', 'auth_epoch')) {
            $user->auth_epoch = max(1, (int) $user->auth_epoch) + 1;
        }
        $user->save();

        Mail::to($email)->send(new DirectionPasswordMail((string) $user->nom, (string) $user->login, $password));

        $row->status = 'sent';
        $row->sent_by = \App\Support\DeveloperMask::name($request->session()->get('space_admin_login', 'Direction'));
        $row->sent_at = now();
        $row->save();

        return response()->json([
            'ok' => true,
            'message' => 'Le nouveau mot de passe a été envoyé à '.$email.'.',
        ]);
    }

    private function authorizeDirection(Request $request): void
    {
        abort_unless(AdminAccess::canSendStaffPassword($request), 403, 'Envoi du mot de passe réservé à la Direction.');
    }
}
