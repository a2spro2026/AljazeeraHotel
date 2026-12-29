<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HotelUser extends Model
{
    public const USER_PROFILS = [
        'Direction',
        'Administration',
        'Réception',
        'S. Commercial',
        'House Keeping',
        'S. Technique',
        'Restau',
    ];

    public const COMM_PROFILS = ['Accueil', 'Administration', 'Facturation', 'Service Achats', 'Service Technique'];

    public const PROFILS = [
        'Direction', 'Administration', 'Réception', 'S. Commercial', 'House Keeping', 'S. Technique',
        'Comptabilité', 'Commercial', 'Maintenance', 'Restauration', 'Restau',
        'Accueil', 'Facturation', 'Service Achats', 'Service Technique',
    ];

    public const CONTRATS = ['CDI', 'CDD', 'Vacataire', 'Stage'];

    public const REMU_TYPES = ['Salaire', 'Journalier', 'Par/H', 'Forfait'];

    public const REMU_DESTS = ['Esp', 'Vir', 'Chq', 'Eff', 'Vers'];

    /** Profils autorisés à ouvrir chaque espace. */
    public const SPACE_PROFILS = [
        'admin' => ['Direction', 'Administration', 'Réception', 'House Keeping', 'Maintenance', 'Restauration', 'Restau'],
        'facturation' => ['Direction', 'Administration', 'Comptabilité', 'Facturation'],
        'commercial' => ['Direction', 'Administration', 'S. Commercial', 'Commercial', 'Accueil', 'Facturation', 'Service Achats', 'S. Technique', 'Service Technique'],
        'administration' => ['Direction', 'Administration'],
    ];

    protected $fillable = [
        'code', 'kind', 'fiche_date', 'nom', 'cin', 'tel', 'adresse', 'profil', 'contrat',
        'debut', 'fin', 'formation', 'remu_type', 'salaire', 'remu_dest', 'login', 'password', 'email', 'autorisations', 'photo', 'cin_copy',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'fiche_date' => 'date:Y-m-d',
            'debut' => 'date:Y-m-d',
            'fin' => 'date:Y-m-d',
            'salaire' => 'decimal:2',
            'password' => 'hashed',
            'autorisations' => 'array',
        ];
    }

    public function canOpen(string $space): bool
    {
        if ($this->kind === 'commercial' && $space === 'commercial') {
            return true;
        }

        return in_array($this->profil, self::SPACE_PROFILS[$space] ?? [], true);
    }

    public function toAdminArray(bool $withPhoto = false): array
    {
        $data = [
            'id' => $this->code,
            'kind' => $this->kind ?: 'user',
            'date' => $this->fiche_date?->format('Y-m-d'),
            'nom' => $this->nom,
            'cin' => $this->cin,
            'tel' => $this->tel,
            'email' => $this->email,
            'adresse' => $this->adresse,
            'profil' => $this->profil,
            'contrat' => $this->contrat,
            'debut' => $this->debut?->format('Y-m-d'),
            'fin' => $this->fin?->format('Y-m-d'),
            'formation' => $this->formation,
            'remu_type' => $this->remu_type,
            'salaire' => $this->salaire,
            'remu_dest' => $this->remu_dest,
            'login' => $this->login,
            'autorisations' => $this->autorisations ?? new \stdClass,
            'has_photo' => filled($this->photo),
            'has_cin_copy' => filled($this->cin_copy),
        ];

        if ($withPhoto) {
            $data['photo'] = $this->photo;
            $data['cin_copy'] = $this->decodedCinCopy();
        }

        return $data;
    }

    /** @return array{name:string,type:string,data:string}|null */
    public function decodedCinCopy(): ?array
    {
        $raw = $this->cin_copy;
        if (! is_string($raw) || $raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (is_array($decoded) && filled($decoded['data'] ?? null)) {
            return [
                'name' => (string) ($decoded['name'] ?? 'Copie CIN'),
                'type' => (string) ($decoded['type'] ?? 'application/octet-stream'),
                'data' => (string) $decoded['data'],
            ];
        }
        if (str_starts_with($raw, 'data:')) {
            $type = str_starts_with($raw, 'data:application/pdf') ? 'application/pdf' : 'image/jpeg';

            return ['name' => 'Copie CIN', 'type' => $type, 'data' => $raw];
        }

        return null;
    }
}
