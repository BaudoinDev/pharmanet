<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vente extends Model
{
    protected $fillable = [
        'pharmacie_id', 'client_id', 'reservation_id',
        'numero_ticket', 'date_vente', 'montant_total',
        'mode_paiement', 'utilisateur_id',
    ];

    protected $casts = [
        'date_vente'    => 'datetime',
        'montant_total' => 'decimal:2',
    ];

    public function pharmacie()    { return $this->belongsTo(Pharmacie::class); }
    public function client()       { return $this->belongsTo(Client::class); }
    public function reservation()  { return $this->belongsTo(Reservation::class); }

    public function utilisateur()
    {
        return $this->belongsTo(UtilisateurPharmacie::class, 'utilisateur_id');
    }

    public static function genererNumeroTicket(): string
    {
        $prefix = 'TK-' . now()->format('Ymd') . '-';
        $count  = self::whereDate('created_at', today())->count() + 1;
        return $prefix . str_pad($count, 4, '0', STR_PAD_LEFT);
    }
}
