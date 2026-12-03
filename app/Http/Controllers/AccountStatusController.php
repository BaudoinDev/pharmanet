<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AccountStatusController extends Controller
{
    public function __invoke(Request $request, User $user)
    {
        Gate::authorize('manageStatus', $user);
        $validated = $request->validate(['status' => ['required', 'in:actif,suspendu']]);
        $user->forceFill($validated)->save();

        return back()->with('success', 'Statut du compte mis à jour.');
    }
}
