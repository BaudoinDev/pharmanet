<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdresseClient extends Model
{
    protected $fillable = [
        'client_id',
        'adresse_text',
        'latitude',
        'longitude',
        'est_principale',
    ];

    protected $casts = [
        'latitude'       => 'float',
        'longitude'      => 'float',
        'est_principale' => 'boolean',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
