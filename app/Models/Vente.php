<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Vente extends Model
{
    protected $fillable = [
        'pharmacie_id', 'client_id', 'reservation_id',
        'numero_ticket', 'date_vente', 'montant_total',
        'mode_paiement', 'utilisateur_id', 'enregistre_par_user_id',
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
        return 'TK-'.now()->format('Ymd').'-'.Str::ulid();
    }
}
