<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class HashSpacePasswordsCommand extends Command
{
    protected $signature = 'hotel:hash-space-passwords';

    protected $description = 'Affiche les hash bcrypt des mots de passe d’espaces, sans modifier le fichier .env';

    public function handle(): int
    {
        $keys = [
            'SPACE_DIRECTION_PASSWORD',
            'SPACE_ADMINISTRATION_PASSWORD',
            'SPACE_FACTURATION_PASSWORD',
            'SPACE_COMMERCIAL_PASSWORD',
        ];

        $this->warn('Aucun fichier n’est modifié. Copiez chaque hash dans le .env du serveur, puis rechargez la config.');

        foreach ($keys as $key) {
            $value = (string) env($key, '');
            if ($value === '') {
                $this->line($key.' : vide');
                continue;
            }
            if (str_starts_with($value, '$2y$') || str_starts_with($value, '$2a$') || str_starts_with($value, '$2b$')) {
                $this->line($key.' : déjà hashé');
                continue;
            }

            $this->line($key.'='.Hash::make($value));
        }

        return self::SUCCESS;
    }
}
