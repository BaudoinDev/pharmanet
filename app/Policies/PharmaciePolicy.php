<?php

namespace App\Policies;

use App\Models\Pharmacie;
use App\Models\User;

class PharmaciePolicy
{
    public function viewDocuments(User $user, Pharmacie $pharmacie): bool
    {
        return $user->status === 'actif' && ($user->role === 'admin' || ($user->role === 'pharmacie' && $user->id === $pharmacie->user_id && $pharmacie->statut !== 'suspendue'));
    }
}
