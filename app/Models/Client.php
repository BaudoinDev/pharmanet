<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $fillable = [
        'user_id', 'nom', 'prenom', 'email',
        'telephone', 'adresse', 'date_naissance', 'sexe',
    ];

    protected function sexe(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null ? null : strtolower($value),
            set: fn (?string $value) => $value === null ? null : ucfirst(strtolower($value)),
        );
    }

    public function user()        { return $this->belongsTo(User::class); }
    public function reservations() { return $this->hasMany(Reservation::class); }
    public function ordonnances()  { return $this->hasMany(Ordonnance::class); }
    public function adresses()     { return $this->hasMany(AdresseClient::class); }

    public function adressePrincipale()
    {
        return $this->hasOne(AdresseClient::class)->where('est_principale', true)->latestOfMany();
    }

    // Alias pour compatibilité
    public function commandes() { return $this->hasMany(Reservation::class); }
}
