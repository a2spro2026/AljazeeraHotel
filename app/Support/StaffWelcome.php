<?php

namespace App\Support;

class StaffWelcome
{
    public static function accessMessage(?string $nom, ?string $profil): string
    {
        $hello = self::hello($nom);
        $role = self::roleLabel($profil);

        return match (self::roleKey($profil)) {
            'direction' => $hello.'bienvenue à la Direction. Nous sommes heureux de vous accueillir et vous souhaitons une journée claire pour piloter l’hôtel.',
            'administration' => $hello.'bienvenue en Administration. Merci pour votre présence : votre travail aide toute l’équipe à avancer sereinement.',
            'reception' => $hello.'bienvenue à la Réception. Nous vous souhaitons une belle journée d’accueil, tout en douceur avec nos clients.',
            'commercial' => $hello.'bienvenue au Service Commercial. Nous vous souhaitons une belle journée, pleine d’échanges utiles et de belles réservations.',
            'housekeeping' => $hello.'bienvenue en House Keeping. Merci pour votre soin : chaque chambre préparée fait la différence pour nos clients.',
            'technique' => $hello.'bienvenue au Service Technique. Merci pour votre vigilance : votre travail garde l’hôtel confortable et sûr.',
            'restau' => $hello.'bienvenue au Restau. Nous vous souhaitons un service soigné et une belle journée en salle.',
            'facturation' => $hello.'bienvenue en Facturation. Nous vous souhaitons une journée précise et sereine.',
            default => $hello.'bienvenue dans l’espace '.$role.'. Nous sommes heureux de vous accueillir.',
        };
    }

    public static function reconnectMessage(?string $nom, ?string $profil): string
    {
        $hello = self::hello($nom);
        $role = self::roleLabel($profil);

        return $hello.'votre session s’est mise en pause pour protéger l’espace '.$role.'. Reconnectez-vous tranquillement : vos saisies sont conservées, vous pourrez reprendre tout de suite après.';
    }

    public static function warnMessage(?string $nom, ?string $profil): string
    {
        $hello = self::hello($nom);
        $role = self::roleLabel($profil);

        return $hello.'votre session '.$role.' va bientôt se mettre en pause. Confirmez votre présence pour continuer sereinement.';
    }

    public static function loginHint(?string $statutKey): string
    {
        return match ((string) $statutKey) {
            'direction' => 'Bienvenue, Direction. Nous sommes heureux de vous accueillir.',
            'administration' => 'Bienvenue, Administration. Nous sommes heureux de vous accueillir.',
            'reception' => 'Bienvenue, Réception. Nous sommes heureux de vous accueillir.',
            'commercial' => 'Bienvenue, Service Commercial. Nous sommes heureux de vous accueillir.',
            'housekeeping' => 'Bienvenue, House Keeping. Nous sommes heureux de vous accueillir.',
            'technique' => 'Bienvenue, Service Technique. Nous sommes heureux de vous accueillir.',
            'restau' => 'Bienvenue, Restau. Nous sommes heureux de vous accueillir.',
            default => 'Bienvenue sur Al Jazeera Hotel. Nous sommes heureux de vous accueillir.',
        };
    }

    public static function roleLabel(?string $profil): string
    {
        $profil = trim((string) $profil);

        return $profil !== '' ? $profil : 'hôtel';
    }

    private static function hello(?string $nom): string
    {
        $nom = trim((string) $nom);

        return $nom !== '' ? 'Bonjour '.$nom.', ' : 'Bonjour, ';
    }

    private static function roleKey(?string $profil): string
    {
        $value = mb_strtolower(trim((string) $profil), 'UTF-8');

        return match (true) {
            str_contains($value, 'direction') => 'direction',
            str_contains($value, 'administration') => 'administration',
            str_contains($value, 'réception') || str_contains($value, 'reception') || $value === 'accueil' => 'reception',
            str_contains($value, 'commercial') => 'commercial',
            str_contains($value, 'house') || str_contains($value, 'keeping') => 'housekeeping',
            str_contains($value, 'technique') || str_contains($value, 'maintenance') => 'technique',
            $value === 'restau' => 'restau',
            str_contains($value, 'facturation') || str_contains($value, 'comptab') => 'facturation',
            default => 'autre',
        };
    }
}
