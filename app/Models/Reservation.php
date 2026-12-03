<?php

namespace App\Models;

use Carbon\Carbon;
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

    protected $fillable = [
        'client_id', 'pharmacie_id', 'numero_reservation', 'code_retrait',
        'date_reservation', 'date_limite_retrait', 'date_retrait',
        'statut', 'mode_retrait', 'sous_total', 'total',
        'recu_pdf_path', 'qr_code_path', 'commentaire', 'motif_annulation', 'retiree_par',
        'paiement_statut', 'kkiapay_transaction_id', 'paiement_date',
    ];

    protected $casts = [
        'date_reservation'    => 'datetime',
        'date_limite_retrait' => 'datetime',
        'date_retrait'        => 'datetime',
        'paiement_date'       => 'datetime',
        'sous_total'          => 'decimal:2',
        'total'               => 'decimal:2',
    ];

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
        $annee  = date('Y');
        $compte = self::whereYear('created_at', $annee)->withTrashed()->count() + 1;
        return 'RES-' . $annee . '-' . str_pad($compte, 5, '0', STR_PAD_LEFT);
    }

    public static function genererCodeRetrait(): string
    {
        $compte = self::withTrashed()->count() + 1;
        return 'R-' . str_pad($compte, 5, '0', STR_PAD_LEFT);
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
        return in_array($this->statut, [self::STATUT_EN_ATTENTE, self::STATUT_CONFIRMEE]);
    }

    public function confirmer(): bool
    {
        if ($this->statut !== self::STATUT_EN_ATTENTE) return false;
        return $this->update(['statut' => self::STATUT_CONFIRMEE]);
    }

    public function marquerPrete(): bool
    {
        if ($this->statut !== self::STATUT_CONFIRMEE) return false;
        return $this->update(['statut' => self::STATUT_PRETE]);
    }

    public function marquerRetiree(int $utilisateurId): bool
    {
        if ($this->statut !== self::STATUT_PRETE) return false;
        return $this->update([
            'statut'      => self::STATUT_RETIREE,
            'date_retrait' => Carbon::now(),
            'retiree_par'  => $utilisateurId,
        ]);
    }

    public function annuler(string $motif): bool
    {
        if (!$this->peutEtreAnnulee()) return false;
        return $this->update(['statut' => self::STATUT_ANNULEE, 'motif_annulation' => $motif]);
    }

    public function marquerExpiree(): bool
    {
        return $this->update(['statut' => self::STATUT_EXPIREE]);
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
