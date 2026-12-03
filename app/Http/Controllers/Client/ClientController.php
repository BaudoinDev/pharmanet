<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ClientController extends Controller
{
    private function client()
    {
        return \App\Models\Client::where('email', Auth::user()->email)->first();
    }

    public function dashboard()
    {
        return app(ProfileController::class)->dashboard();
    }

    public function commandes()
    {
        return redirect()->route('client.reservations.index', request()->query());
    }

    public function ordonnances()
    {
        return view('client.ordonnances');
    }

    public function profil()
    {
        $client = $this->client();
        return view('client.profil', compact('client'));
    }

    public function updateProfil(Request $request)
    {
        $client = $this->client();
        $user   = Auth::user();

        $request->validate([
            'prenom'         => ['required', 'string', 'max:100'],
            'nom'            => ['required', 'string', 'max:100'],
            'telephone'      => ['required', 'string', 'max:20'],
            'adresse'        => ['nullable', 'string', 'max:255'],
            'date_naissance' => ['required', 'date'],
            'sexe'           => ['required', 'in:homme,femme'],
            'password'       => ['nullable', 'confirmed', 'min:8'],
        ]);

        $client->update($request->only('prenom', 'nom', 'telephone', 'adresse', 'date_naissance', 'sexe'));
        $user->update(['name' => $request->prenom . ' ' . $request->nom]);

        if ($request->filled('password')) {
            $user->update(['password' => Hash::make($request->password)]);
        }

        return back()->with('success', 'Profil mis à jour avec succès.');
    }
}
