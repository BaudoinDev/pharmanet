<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class UtilisateurPharmacie extends Authenticatable
{
    use Notifiable;

    protected $table = 'utilisateurs_pharmacie';

    const ROLE_TITULAIRE  = 'TITULAIRE';
    const ROLE_ADJOINT    = 'ADJOINT';
    const ROLE_PREPARATEUR = 'PREPARATEUR';
    const ROLE_CAISSIER   = 'CAISSIER';

    protected $fillable = [
        'pharmacie_id', 'nom', 'prenom', 'email',
        'password', 'role', 'statut',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed'];

    public function pharmacie()
    {
        return $this->belongsTo(Pharmacie::class);
    }

    public function ventes()
    {
        return $this->hasMany(Vente::class, 'utilisateur_id');
    }

    public function estTitulaire(): bool  { return $this->role === self::ROLE_TITULAIRE; }
    public function estAdjoint(): bool    { return $this->role === self::ROLE_ADJOINT; }
    public function peutSupprimer(): bool { return $this->role === self::ROLE_TITULAIRE; }

    public function peutGererEquipe(): bool
    {
        return in_array($this->role, [self::ROLE_TITULAIRE, self::ROLE_ADJOINT]);
    }

    public function peutEncaisser(): bool
    {
        return in_array($this->role, [self::ROLE_TITULAIRE, self::ROLE_CAISSIER]);
    }

    public function estActif(): bool { return $this->statut === 'ACTIF'; }

    public function nomComplet(): string { return "{$this->prenom} {$this->nom}"; }
}
