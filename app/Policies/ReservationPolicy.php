<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function view(User $user, Reservation $reservation): bool
    {
        if ($user->status !== 'actif') {
            return false;
        }
        if ($user->role === 'admin') {
            return true;
        }
        if ($user->role === 'client') {
            return $user->client !== null && $user->client->id === $reservation->client_id;
        }

        return $this->update($user, $reservation);
    }

    public function update(User $user, Reservation $reservation): bool
    {
        $pharmacy = $user->pharmacie()->first();

        return $user->status === 'actif' && $user->role === 'pharmacie' && $pharmacy !== null && $pharmacy->statut === 'acceptee' && $pharmacy->id === $reservation->pharmacie_id;
    }

    public function pay(User $user, Reservation $reservation): bool
    {
        return $user->status === 'actif' && $user->role === 'client' && $user->client !== null && $user->client->id === $reservation->client_id;
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        return $this->pay($user, $reservation);
    }
}
