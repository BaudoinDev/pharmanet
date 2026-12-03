<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function manageStatus(User $actor, User $target): bool
    {
        return $actor->status === 'actif' && $actor->role === 'admin' && $actor->id !== $target->id;
    }
}
