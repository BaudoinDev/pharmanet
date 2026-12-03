<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pharmacie extends Model
{
    protected $fillable = [
        'user_id', 'nom', 'adresse', 'telephone',
        'numero_agrement', 'statut', 'logo', 'garde',
        'documents', 'latitude', 'longitude', 'accepte_assurance',
    ];

    protected $casts = [
        'documents'        => 'array',
        'latitude'         => 'float',
        'longitude'        => 'float',
        'garde'            => 'boolean',
        'accepte_assurance' => 'boolean',
    ];

    public function user()         { return $this->belongsTo(User::class); }
    public function utilisateurs() { return $this->hasMany(UtilisateurPharmacie::class); }
    public function ventes()       { return $this->hasMany(Vente::class); }

    public function medicaments()
    {
        return $this->belongsToMany(Medicament::class, 'medicament_pharmacie')
                    ->withPivot('stock', 'prix')
                    ->withTimestamps();
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    // Alias maintenu pour compatibilité avec les vues existantes
    public function commandes()
    {
        return $this->hasMany(Reservation::class);
    }

    public function scopeAccepteAssurance($query)
    {
        return $query->where('accepte_assurance', true);
    }
}
