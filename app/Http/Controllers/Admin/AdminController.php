<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Pharmacie;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class AdminController extends Controller
{
    public function dashboard()
    {
        $demandesEnAttente = Pharmacie::where('statut', 'en_attente')
            ->with('user')
            ->latest()
            ->get();

        $stats = [
            'pharmacies_total'    => Pharmacie::count(),
            'pharmacies_actives'  => Pharmacie::where('statut', 'acceptee')->count(),
            'pharmacies_attente'  => $demandesEnAttente->count(),
            'pharmacies_suspendues' => Pharmacie::where('statut', 'suspendue')->count(),
            'clients_total'       => Client::count(),
            'commandes_mois'      => Reservation::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'commandes_semaine'   => Reservation::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
        ];

        return view('admin.dashboard', compact('demandesEnAttente', 'stats'));
    }

    public function pharmacies(Request $request)
    {
        $pharmacies = Pharmacie::with('user')
            ->when($request->statut, fn($q) => $q->where('statut', $request->statut))
            ->latest()
            ->get();

        $counts = [
            'toutes'    => Pharmacie::count(),
            'en_attente'=> Pharmacie::where('statut', 'en_attente')->count(),
            'acceptee'  => Pharmacie::where('statut', 'acceptee')->count(),
            'refusee'   => Pharmacie::where('statut', 'refusee')->count(),
            'suspendue' => Pharmacie::where('statut', 'suspendue')->count(),
        ];

        return view('admin.pharmacies', compact('pharmacies', 'counts'));
    }

    public function demandesPharmacies()
    {
        $demandes = Pharmacie::where('statut', 'en_attente')
            ->with('user')
            ->latest()
            ->get();

        return view('admin.demandes-pharmacies', compact('demandes'));
    }

    public function clients(Request $request)
    {
        $clients = Client::with('user')
            ->when($request->search, function ($q) use ($request) {
                $q->where('nom', 'like', "%{$request->search}%")
                  ->orWhere('prenom', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            })
            ->latest()
            ->get();

        return view('admin.clients', compact('clients'));
    }

    public function supprimerClient(Client $client)
    {
        $nom = $client->prenom . ' ' . $client->nom;
        $client->user?->delete();
        $client->delete();

        return back()->with('success', "Le client « {$nom} » a été supprimé.");
    }

    public function approuverPharmacie(Pharmacie $pharmacie)
    {
        $pharmacie->update(['statut' => 'acceptee']);

        return back()->with('success', "La pharmacie « {$pharmacie->nom} » a été approuvée.");
    }

    public function refuserPharmacie(Pharmacie $pharmacie)
    {
        $pharmacie->update(['statut' => 'refusee']);

        return back()->with('success', "La pharmacie « {$pharmacie->nom} » a été refusée.");
    }

    public function administrateurs()
    {
        $admins = User::where('role', 'admin')->latest()->get();
        return view('admin.administrateurs', compact('admins'));
    }

    public function storeAdministrateur(Request $request)
    {
        $request->validate([
            'name'     => ['required', 'string', 'max:150'],
            'email'    => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => 'admin',
        ]);

        return redirect()->route('admin.administrateurs')
            ->with('success', "L'administrateur « {$request->name} » a été créé avec succès.");
    }

    public function supprimerAdministrateur(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        }

        if ($user->role !== 'admin') {
            return back()->with('error', 'Utilisateur introuvable.');
        }

        $name = $user->name;
        $user->delete();

        return back()->with('success', "L'administrateur « {$name} » a été supprimé.");
    }
}
