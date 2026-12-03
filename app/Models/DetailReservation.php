<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailReservation extends Model
{
    protected $table = 'detail_reservations';

    protected $fillable = [
        'reservation_id', 'medicament_id', 'nom_medicament',
        'quantite', 'prix_unitaire', 'sous_total', 'necessite_ordonnance',
    ];

    protected $casts = [
        'prix_unitaire'       => 'decimal:2',
        'sous_total'          => 'decimal:2',
        'necessite_ordonnance' => 'boolean',
    ];

    public function reservation() { return $this->belongsTo(Reservation::class); }
    public function medicament()  { return $this->belongsTo(Medicament::class); }

    public function calculerSousTotal(): float
    {
        return (float) ($this->quantite * $this->prix_unitaire);
    }
}
