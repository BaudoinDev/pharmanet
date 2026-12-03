<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categorie extends Model
{
    protected $fillable = [
        'created_by_pharmacie_id',
        'nom',
        'description',
    ];

    public function medicaments()
    {
        return $this->hasMany(Medicament::class);
    }
}
