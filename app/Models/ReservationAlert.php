<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ReservationAlert extends Model
{
    public $timestamps = false;

    protected $fillable = ['reservation_event_id', 'user_id', 'read_at', 'created_at'];

    protected $casts = ['read_at' => 'datetime', 'created_at' => 'datetime'];

    public function event()
    {
        return $this->belongsTo(ReservationEvent::class, 'reservation_event_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $query->where('user_id', $user->id);
        if ($user->status !== 'actif' || ! in_array($user->role, ['client', 'pharmacie'], true)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('event.reservation', function (Builder $reservation) use ($user) {
            if ($user->role === 'client') {
                $reservation->whereHas('client', fn (Builder $client) => $client->where('user_id', $user->id));
            } else {
                $reservation->whereHas('pharmacie', fn (Builder $pharmacy) => $pharmacy->where('user_id', $user->id)->where('statut', 'acceptee'));
            }
        });
    }
}
