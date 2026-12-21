<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class HashSpacePasswordsCommand extends Command
{
    protected $signature = 'hotel:hash-space-passwords {--write : Remplace les mots de passe en clair du .env par leur hash bcrypt}';

    protected $description = 'Hash bcrypt des mots de passe d’espaces. Sans --write, affiche seulement le résultat.';

    public function handle(): int
    {
        $keys = [
            'SPACE_DIRECTION_PASSWORD',
            'SPACE_ADMINISTRATION_PASSWORD',
            'SPACE_FACTURATION_PASSWORD',
            'SPACE_COMMERCIAL_PASSWORD',
        ];

        $write = (bool) $this->option('write');
        $envPath = base_path('.env');
        $env = is_file($envPath) ? (string) file_get_contents($envPath) : '';
        $fileValues = $this->readEnvFile($env);

        if (! $write) {
            $this->warn('Aucun fichier n’est modifié. Relancez avec --write pour enregistrer les hash dans le .env.');
        }

        foreach ($keys as $key) {
            $value = (string) ($fileValues[$key] ?? env($key, ''));
            if ($value === '') {
                $this->line($key.' : vide');
                continue;
            }
            if ($this->looksHashed($value)) {
                $this->line($key.' : déjà hashé');
                continue;
            }

            $hash = Hash::make($value);
            if (! $write) {
                $this->line($key.' : à hasher');
                continue;
            }

            $quoted = "'".$hash."'";
            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';
            if (preg_match($pattern, $env)) {
                $env = (string) preg_replace($pattern, $key.'='.$quoted, $env, 1);
            } else {
                $env .= PHP_EOL.$key.'='.$quoted.PHP_EOL;
            }
            $this->line($key.' : hash enregistré');
        }

        if ($write && $env !== '') {
            file_put_contents($envPath, $env);
        }

        return self::SUCCESS;
    }

    private function looksHashed(string $value): bool
    {
        return str_starts_with($value, '$2y$')
            || str_starts_with($value, '$2a$')
            || str_starts_with($value, '$2b$');
    }

    /** @return array<string,string> */
    private function readEnvFile(string $env): array
    {
        $values = [];
        foreach (preg_split("/\r\n|\n|\r/", $env) ?: [] as $line) {
            if (! preg_match('/^([A-Z0-9_]+)=(.*)$/', $line, $match)) {
                continue;
            }
            $raw = trim($match[2]);
            if (
                (str_starts_with($raw, '"') && str_ends_with($raw, '"'))
                || (str_starts_with($raw, "'") && str_ends_with($raw, "'"))
            ) {
                $raw = substr($raw, 1, -1);
            }
            $values[$match[1]] = $raw;
        }

        return $values;
    }
}
