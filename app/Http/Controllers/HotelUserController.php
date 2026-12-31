<?php

namespace App\Http\Controllers;

use App\Models\HotelUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HotelUserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeManager($request);

        return response()->json(['users' => $this->list()]);
    }

    public function show(Request $request, string $code): JsonResponse
    {
        $this->authorizeManager($request);

        $user = HotelUser::where('code', $code)->firstOrFail();

        return response()->json(['user' => $user->toAdminArray(true)]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeManager($request);

        $existing = $request->filled('edit')
            ? HotelUser::where('code', $request->input('edit'))->firstOrFail()
            : null;

        $kind = $request->input('kind', $existing?->kind ?: 'user');
        if (! in_array($kind, ['user', 'commercial'], true)) {
            $kind = 'user';
        }

        $reserved = collect(config('admin_spaces'))
            ->pluck('login')
            ->filter()
            ->map(fn ($login) => mb_strtolower((string) $login))
            ->all();

        $allowedProfils = $kind === 'commercial' ? HotelUser::COMM_PROFILS : HotelUser::USER_PROFILS;

        $data = $request->validate([
            'fiche_date' => ['nullable', 'date'],
            'nom' => ['required', 'string', 'max:255'],
            'cin' => ['nullable', 'string', 'max:30'],
            'tel' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:160'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'profil' => ['required', Rule::in($allowedProfils)],
            'contrat' => ['nullable', Rule::in(HotelUser::CONTRATS)],
            'debut' => ['nullable', 'date'],
            'fin' => ['nullable', 'date', 'after_or_equal:debut'],
            'formation' => ['nullable', 'string', 'max:255'],
            'remu_type' => ['nullable', Rule::in(HotelUser::REMU_TYPES)],
            'salaire' => ['nullable', 'numeric', 'min:0'],
            'remu_dest' => ['nullable', Rule::in(HotelUser::REMU_DESTS)],
            'autorisations' => ['nullable', 'array'],
            'login' => [
                'required', 'string', 'min:3', 'max:60', 'regex:/^[\p{L}0-9._@-]+$/u',
                Rule::unique('hotel_users', 'login')->ignore($existing?->id),
                function (string $attribute, mixed $value, \Closure $fail) use ($reserved) {
                    if (in_array(mb_strtolower((string) $value), $reserved, true)) {
                        $fail('Ce login est réservé.');
                    }
                },
            ],
            'password' => [$existing ? 'nullable' : 'required', 'string', 'min:10', 'max:100', 'regex:/^(?=.*\p{L})(?=.*\d).+$/u'],
            'photo' => ['nullable', 'string', 'max:560000'],
            'cin_copy' => ['nullable'],
        ], [
            'nom.required' => 'Le nom est obligatoire.',
            'profil.required' => 'Le profil est obligatoire.',
            'profil.in' => 'Profil invalide.',
            'contrat.in' => 'Type de contrat invalide.',
            'remu_type.in' => 'Type de rémunération invalide.',
            'remu_dest.in' => 'Destination de rémunération invalide.',
            'debut.date' => 'Date de début invalide.',
            'fin.date' => 'Date de fin invalide.',
            'fin.after_or_equal' => 'La date de fin doit être après la date de début.',
            'salaire.numeric' => 'Rémunération invalide.',
            'salaire.min' => 'Rémunération invalide.',
            'login.required' => 'Le login est obligatoire.',
            'login.min' => 'Le login doit contenir au moins 3 caractères.',
            'login.max' => 'Le login est trop long.',
            'login.regex' => 'Le login ne peut contenir que des lettres, chiffres, point, tiret, _ ou @.',
            'fiche_date.date' => 'Date invalide.',
            'login.unique' => 'Ce login est déjà utilisé.',
            'email.email' => 'L’e-mail n’est pas valide.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.min' => 'Le mot de passe doit contenir au moins 10 caractères.',
            'password.regex' => 'Le mot de passe doit contenir au moins une lettre et un chiffre.',
            'photo.max' => 'La photo est trop volumineuse.',
            'password.max' => 'Le mot de passe est trop long.',
        ]);

        $data['kind'] = $kind;
        $data['fiche_date'] = $data['fiche_date'] ?? now()->toDateString();
        $data = array_merge(
            array_fill_keys(['cin', 'tel', 'email', 'adresse', 'contrat', 'debut', 'fin', 'formation', 'remu_type', 'salaire', 'remu_dest', 'autorisations'], null),
            $data
        );

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        } else {
            $data['password'] = trim($data['password']);
        }

        if (! array_key_exists('photo', $data) || $data['photo'] === null || $data['photo'] === '') {
            unset($data['photo']);
        } else {
            $this->assertPhoto((string) $data['photo']);
        }

        $cinCopy = $this->normalizeCinCopy($request->input('cin_copy'));
        if ($cinCopy === null) {
            unset($data['cin_copy']);
        } else {
            $data['cin_copy'] = $cinCopy;
        }

        if (! array_key_exists('autorisations', $data) || $data['autorisations'] === null) {
            unset($data['autorisations']);
        } else {
            $data['autorisations'] = \App\Support\HotelExercice::guardGrants(
                $request,
                $this->normalizeAutorisations($data['autorisations']),
                $existing?->autorisations
            );
        }

        if ($existing) {
            $passwordChanged = array_key_exists('password', $data);
            $existing->update($data);
            $user = $existing->fresh();
            if ($passwordChanged && \Illuminate\Support\Facades\Schema::hasColumn('hotel_users', 'auth_epoch')) {
                $user->auth_epoch = max(1, (int) $user->auth_epoch) + 1;
                $user->save();
            }
        } else {
            $user = HotelUser::create($data + ['code' => $this->nextCode($kind)]);
        }

        $this->syncSessionAuthIfCurrent($request, $user);

        return response()->json(['users' => $this->list()]);
    }

    public function saveAuth(Request $request, string $code): JsonResponse
    {
        $this->authorizeManager($request);

        $user = HotelUser::where('code', $code)->firstOrFail();
        $data = $request->validate([
            'autorisations' => ['required', 'array'],
            'autorisations.*' => ['array'],
            'autorisations.*.saisir' => ['sometimes', 'boolean'],
            'autorisations.*.modifier' => ['sometimes', 'boolean'],
            'autorisations.*.supprimer' => ['sometimes', 'boolean'],
            'autorisations.*.imprimer' => ['sometimes', 'boolean'],
            'autorisations.*.voir' => ['sometimes', 'boolean'],
        ]);
        $auth = \App\Support\HotelExercice::guardGrants(
            $request,
            $this->normalizeAutorisations($data['autorisations']),
            $user->autorisations
        );
        $user->update(['autorisations' => $auth]);
        $this->syncSessionAuthIfCurrent($request, $user->fresh());

        return response()->json(['users' => $this->list()]);
    }

    private function assertPhoto(string $photo): void
    {
        abort_unless(
            (bool) preg_match('#^data:image/(jpeg|jpg|png|webp);base64,#i', $photo),
            422,
            'La photo doit être une image JPEG, PNG ou WebP.'
        );
        $raw = substr($photo, (int) strpos($photo, ',') + 1);
        $binary = base64_decode($raw, true);
        abort_if($binary === false || strlen($binary) > 400 * 1024, 422, 'La photo dépasse 400 Ko.');
    }

    private function normalizeCinCopy(mixed $raw): ?string
    {
        if ($raw === null || $raw === '' || $raw === []) {
            return null;
        }

        if (is_string($raw)) {
            $trim = trim($raw);
            if ($trim === '') {
                return null;
            }
            abort_if(strlen($trim) > 2500000, 422, 'Copie CIN trop volumineuse.');
            $decoded = json_decode($trim, true);
            if (is_array($decoded)) {
                $raw = $decoded;
            } elseif (str_starts_with($trim, 'data:')) {
                $raw = [
                    'name' => 'Copie CIN',
                    'type' => str_starts_with($trim, 'data:application/pdf') ? 'application/pdf' : 'image/jpeg',
                    'data' => $trim,
                ];
            } else {
                abort(422, 'Copie CIN invalide.');
            }
        }

        abort_unless(is_array($raw) && filled($raw['data'] ?? null) && is_string($raw['data']), 422, 'Copie CIN invalide.');
        $data = $raw['data'];
        abort_if(strlen($data) > 2500000, 422, 'Copie CIN trop volumineuse.');
        abort_unless(
            str_starts_with($data, 'data:image/') || str_starts_with($data, 'data:application/pdf'),
            422,
            'La copie CIN doit être une image ou un PDF.'
        );

        return json_encode([
            'name' => mb_substr((string) ($raw['name'] ?? 'Copie CIN'), 0, 180),
            'type' => (string) ($raw['type'] ?? (str_starts_with($data, 'data:application/pdf') ? 'application/pdf' : 'image/jpeg')),
            'data' => $data,
        ], JSON_UNESCAPED_SLASHES);
    }

    /** @param  array<string,mixed>  $raw */
    private function normalizeAutorisations(array $raw): array
    {
        $perms = ['saisir', 'modifier', 'supprimer', 'imprimer', 'voir'];
        $out = [];
        foreach ($raw as $menu => $row) {
            if (! is_string($menu) || $menu === '' || ! is_array($row)) {
                continue;
            }
            $out[$menu] = [];
            foreach ($perms as $perm) {
                $out[$menu][$perm] = filter_var($row[$perm] ?? false, FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $out;
    }

    private function syncSessionAuthIfCurrent(Request $request, HotelUser $user): void
    {
        $login = (string) $request->session()->get('space_admin_login', '');
        if ($login === '' || strcasecmp($login, (string) $user->login) !== 0) {
            return;
        }
        $request->session()->put('space_admin_profil', $user->profil);
        $request->session()->put('space_admin_nom', $user->nom);
        if (\Illuminate\Support\Facades\Schema::hasColumn('hotel_users', 'auth_epoch')) {
            $request->session()->put('space_auth_epoch', max(1, (int) $user->fresh()->auth_epoch));
        }
        $authMatrix = $user->autorisations;
        $hasAuthMatrix = is_array($authMatrix) && $authMatrix !== [];
        $request->session()->put(
            'space_admin_auth',
            (in_array($user->profil, ['Direction', 'Administration'], true) && ! $hasAuthMatrix) ? null : ($authMatrix ?? [])
        );
    }

    public function destroy(Request $request, string $code): JsonResponse
    {
        $this->authorizeManager($request);

        $user = HotelUser::where('code', $code)->firstOrFail();
        abort_if(
            strcasecmp($user->login, (string) $request->session()->get('space_admin_login')) === 0,
            422,
            'Vous ne pouvez pas supprimer votre propre compte.'
        );
        $user->delete();

        return response()->json(['users' => $this->list()]);
    }

    private function authorizeManager(Request $request): void
    {
        abort_unless(
            $request->session()->get('space_admin') && \App\Support\AdminAccess::canManageUsers($request),
            403,
            'Gestion des utilisateurs réservée à la Direction.'
        );
    }

    private function list(): array
    {
        return HotelUser::orderBy('code')->get()->map->toAdminArray()->all();
    }

    private function nextCode(string $kind = 'user'): string
    {
        $prefix = $kind === 'commercial' ? 'Co' : 'Ut';
        $max = HotelUser::pluck('code')
            ->map(fn ($code) => preg_match('/^'.$prefix.'(\d+)$/i', $code, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;

        return $prefix.str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }
}
