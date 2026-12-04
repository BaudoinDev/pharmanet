<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['reservation_id', 'actor_id', 'actor_role', 'kind', 'reservation_status', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];

    public const LABELS = [
        'created' => 'Réservation créée', 'confirmed' => 'Réservation confirmée',
        'ready' => 'Réservation prête pour le retrait', 'cancelled' => 'Réservation annulée',
        'expired' => 'Réservation expirée', 'collected' => 'Retrait effectué',
        'prescription_submitted' => 'Ordonnance transmise pour examen',
        'prescription_approved' => 'Ordonnance validée', 'prescription_rejected' => 'Ordonnance refusée',
        'payment_confirmed' => 'Paiement confirmé',
    ];

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    public function label(): string
    {
        return self::LABELS[$this->kind] ?? 'Réservation mise à jour';
    }

    public function actorLabel(): string
    {
        return match ($this->actor_role) {
            'client' => 'Client', 'pharmacie' => 'Pharmacie', 'admin' => 'Administration',
            'payment' => 'Service de paiement', default => 'Système',
        };
    }
}
