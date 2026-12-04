<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reservation extends Model
{
    use SoftDeletes;

    const STATUT_EN_ATTENTE = 'EN_ATTENTE';
    const STATUT_CONFIRMEE  = 'CONFIRMEE';
    const STATUT_PRETE      = 'PRETE';
    const STATUT_RETIREE    = 'RETIREE';
    const STATUT_ANNULEE    = 'ANNULEE';
    const STATUT_EXPIREE    = 'EXPIREE';

    const PAIEMENT_PENDING = 'PENDING';
    const PAIEMENT_PAYEE   = 'PAYEE';
    const PAIEMENT_ECHOUEE = 'ECHOUEE';

    protected $attributes = ['paiement_statut' => self::PAIEMENT_PENDING];

    protected $fillable = [
        'client_id', 'pharmacie_id', 'numero_reservation', 'code_retrait',
        'date_reservation', 'date_limite_retrait', 'date_retrait',
        'statut', 'mode_retrait', 'sous_total', 'total',
        'recu_pdf_path', 'qr_code_path', 'commentaire', 'motif_annulation', 'retiree_par',
        'paiement_statut', 'kkiapay_transaction_id', 'paiement_date',
    ];

    protected $casts = [
        'stock_reserved_at' => 'datetime',
        'stock_released_at' => 'datetime',
        'date_reservation'    => 'datetime',
        'date_limite_retrait' => 'datetime',
        'date_retrait'        => 'datetime',
        'paiement_date'       => 'datetime',
        'sous_total'          => 'decimal:2',
        'total'               => 'decimal:2',
    ];

    public function events() { return $this->hasMany(ReservationEvent::class); }

    public function client()     { return $this->belongsTo(Client::class); }
    public function pharmacie()  { return $this->belongsTo(Pharmacie::class); }
    public function details()    { return $this->hasMany(DetailReservation::class); }
    public function ordonnance() { return $this->hasOne(Ordonnance::class); }
    public function vente()      { return $this->hasOne(Vente::class); }

    public function retireePar()
    {
        return $this->belongsTo(UtilisateurPharmacie::class, 'retiree_par');
    }

    public static function genererNumero(): string
    {
        return 'RES-'.now()->year.'-'.Str::ulid();
    }

    public static function genererCodeRetrait(): string
    {
        return strtoupper(Str::random(12));
    }

    public function estPayee(): bool
    {
        return $this->paiement_statut === self::PAIEMENT_PAYEE;
    }

    public function estExpiree(): bool
    {
        return $this->date_limite_retrait->isPast()
            && !in_array($this->statut, [self::STATUT_RETIREE, self::STATUT_ANNULEE, self::STATUT_EXPIREE]);
    }

    public function peutEtreAnnulee(): bool
    {
        return !$this->estPayee() && in_array($this->statut, [self::STATUT_EN_ATTENTE, self::STATUT_CONFIRMEE]);
    }

    public function scopeEnAttente($query)
    {
        return $query->where('statut', self::STATUT_EN_ATTENTE);
    }

    public function scopeExpirees($query)
    {
        return $query->where('date_limite_retrait', '<', Carbon::now())
            ->whereIn('statut', [self::STATUT_EN_ATTENTE, self::STATUT_CONFIRMEE, self::STATUT_PRETE]);
    }

    public function labelStatut(): string
    {
        return match($this->statut) {
            self::STATUT_EN_ATTENTE => 'En attente',
            self::STATUT_CONFIRMEE  => 'Confirmée',
            self::STATUT_PRETE      => 'Prête',
            self::STATUT_RETIREE    => 'Retirée',
            self::STATUT_ANNULEE    => 'Annulée',
            self::STATUT_EXPIREE    => 'Expirée',
            default                 => $this->statut,
        };
    }
}
