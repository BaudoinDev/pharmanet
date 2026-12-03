<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Ordonnance extends Model
{
    const STATUT_EN_ATTENTE = 'EN_ATTENTE';
    const STATUT_VALIDEE    = 'VALIDEE';
    const STATUT_REFUSEE    = 'REFUSEE';

    protected $fillable = [
        'reservation_id', 'client_id', 'fichier_path',
        'nom_medecin', 'date_prescription', 'validite_jours',
        'statut', 'motif_refus', 'validee_par', 'date_validation',
    ];

    protected $casts = [
        'validite_jours' => 'integer',
        'date_prescription' => 'date',
        'date_validation'   => 'datetime',
    ];

    public function reservation() { return $this->belongsTo(Reservation::class); }
    public function client()      { return $this->belongsTo(Client::class); }

    public function validateePar()
    {
        return $this->belongsTo(UtilisateurPharmacie::class, 'validee_par');
    }

    public function estValide(): bool
    {
        return $this->statut === self::STATUT_VALIDEE && $this->date_prescription !== null && $this->validite_jours > 0;
    }

    public function estExpiree(): bool
    {
        if (!$this->date_prescription) return false;
        return $this->date_prescription->copy()->addDays($this->validite_jours)->endOfDay()->isPast();
    }

}
