<?php

namespace App\Policies;

use App\Models\Categorie;
use App\Models\User;

class CategoriePolicy
{
    public function update(User $user, Categorie $categorie): bool
    {
        if ($user->status !== 'actif') {
            return false;
        }
        if ($user->role === 'admin') {
            return true;
        }
        $pharmacy = $user->pharmacie()->first();

        return $user->role === 'pharmacie' && $pharmacy !== null && $pharmacy->statut === 'acceptee'
            && $categorie->created_by_pharmacie_id !== null && $pharmacy->id === $categorie->created_by_pharmacie_id
            && ! $categorie->medicaments()->whereHas('pharmacies', fn ($q) => $q->where('pharmacies.id', '<>', $pharmacy->id))->exists();
    }

    public function delete(User $user, Categorie $categorie): bool
    {
        return $this->update($user, $categorie);
    }
}
