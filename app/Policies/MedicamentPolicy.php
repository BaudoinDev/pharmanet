<?php

namespace App\Policies;

use App\Models\Medicament;
use App\Models\User;

class MedicamentPolicy
{
    public function updateInventory(User $user, Medicament $medicament): bool
    {
        $pharmacy = $user->pharmacie()->first();

        return $user->status === 'actif' && $user->role === 'pharmacie' && $pharmacy !== null && $pharmacy->statut === 'acceptee' && $pharmacy->medicaments()->whereKey($medicament->id)->exists();
    }

    public function update(User $user, Medicament $medicament): bool
    {
        if ($user->status === 'actif' && $user->role === 'admin') {
            return true;
        }

        return $this->updateInventory($user, $medicament) && ! $medicament->pharmacies()->where('pharmacies.id', '<>', $user->pharmacie->id)->exists();
    }
}
