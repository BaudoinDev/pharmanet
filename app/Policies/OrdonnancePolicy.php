<?php

namespace App\Policies;

use App\Models\Ordonnance;
use App\Models\User;

class OrdonnancePolicy
{
    public function view(User $user, Ordonnance $ordonnance): bool
    {
        if ($user->status !== 'actif') {
            return false;
        }
        if ($user->role === 'admin') {
            return true;
        }
        if ($user->role === 'client') {
            return $user->client !== null && $user->client->id === $ordonnance->client_id;
        }
        $pharmacy = $user->pharmacie()->first();

        return $user->role === 'pharmacie' && $pharmacy !== null && $pharmacy->statut === 'acceptee' && $ordonnance->reservation !== null && $pharmacy->id === $ordonnance->reservation->pharmacie_id;
    }
}
