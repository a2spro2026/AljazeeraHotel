<?php

namespace App\Support;

/** L'identifiant du développeur ne sort jamais du serveur : un nom neutre le remplace à l'écran et dans l'historique. */
class DeveloperMask
{
    public const ALIAS = 'Développeur';

    private const FIELDS = 'by|par|commercial|responsable|parLogin|parNom|[A-Za-z]+Par(?:Login|Nom)?|[A-Za-z]+By';

    public static function isDeveloper(mixed $login): bool
    {
        $dev = trim((string) config('admin_spaces.developer_login', ''));

        return $dev !== '' && is_string($login) && strcasecmp(trim($login), $dev) === 0;
    }

    /** Photo de profil gardée hors du dossier public, affichée seulement dans la session du développeur. */
    public static function photo(): ?string
    {
        $path = storage_path('app/private/developer-photo.jpg');
        $data = is_file($path) ? file_get_contents($path) : false;

        return $data ? 'data:image/jpeg;base64,'.base64_encode($data) : null;
    }

    public static function name(mixed $login): string
    {
        return self::isDeveloper($login) ? self::ALIAS : (string) $login;
    }

    /** Remplace l'identifiant dans les champs « auteur » d'un document JSON. */
    public static function scrubJson(string $json): string
    {
        $dev = trim((string) config('admin_spaces.developer_login', ''));
        if ($dev === '' || stripos($json, $dev) === false) {
            return $json;
        }
        $pattern = '/("(?:'.self::FIELDS.')"\s*:\s*")\s*'.preg_quote($dev, '/').'\s*"/i';

        return preg_replace($pattern, '${1}'.self::ALIAS.'"', $json) ?? $json;
    }

    public static function scrub(array $data): array
    {
        $dev = trim((string) config('admin_spaces.developer_login', ''));
        if ($dev === '' || $data === []) {
            return $data;
        }
        $json = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($json === false || stripos($json, $dev) === false) {
            return $data;
        }
        $clean = self::scrubJson($json);

        return $clean === $json ? $data : (json_decode($clean, true) ?: $data);
    }
}
