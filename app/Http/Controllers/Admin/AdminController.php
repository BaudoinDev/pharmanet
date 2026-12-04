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
        $pharmacyCounts = Pharmacie::selectRaw('statut, COUNT(*) as total')->groupBy('statut')->pluck('total', 'statut');
        $demandesEnAttente = Pharmacie::where('statut', 'en_attente')->with('user')->latest()->orderByDesc('id')->limit(8)->get();
        $stats = [
            'pharmacies_total' => $pharmacyCounts->sum(), 'pharmacies_actives' => $pharmacyCounts['acceptee'] ?? 0,
            'pharmacies_attente' => $pharmacyCounts['en_attente'] ?? 0, 'pharmacies_suspendues' => $pharmacyCounts['suspendue'] ?? 0,
            'clients_total' => Client::count(),
            'commandes_mois' => Reservation::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'commandes_semaine' => Reservation::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
        ];

        return view('admin.dashboard', compact('demandesEnAttente', 'stats'));
    }

    public function pharmacies(Request $request)
    {
        $data = $request->validate(['statut' => ['nullable', 'in:en_attente,acceptee,refusee,suspendue'], 'search' => ['nullable', 'string', 'max:100']]);
        $grouped = Pharmacie::selectRaw('statut, COUNT(*) as total')->groupBy('statut')->pluck('total', 'statut');
        $counts = ['toutes' => $grouped->sum(), 'en_attente' => $grouped['en_attente'] ?? 0, 'acceptee' => $grouped['acceptee'] ?? 0, 'refusee' => $grouped['refusee'] ?? 0, 'suspendue' => $grouped['suspendue'] ?? 0];
        $pharmacies = Pharmacie::with('user')
            ->when($data['statut'] ?? null, fn ($q, $status) => $q->where('statut', $status))
            ->when($data['search'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q->where('nom', 'like', '%'.$term.'%')->orWhere('adresse', 'like', '%'.$term.'%')->orWhereHas('user', fn ($q) => $q->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%'))))
            ->latest()->orderByDesc('id')->paginate(20)->withQueryString();

        return view('admin.pharmacies', compact('pharmacies', 'counts'));
    }

    public function demandesPharmacies()
    {
        $demandes = Pharmacie::where('statut', 'en_attente')->with('user')->latest()->orderByDesc('id')->paginate(20)->withQueryString();

        return view('admin.demandes-pharmacies', compact('demandes'));
    }

    public function clients(Request $request)
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $summary = Client::selectRaw('COUNT(*) as total, SUM(CASE WHEN LOWER(sexe) = ? THEN 1 ELSE 0 END) as hommes, SUM(CASE WHEN LOWER(sexe) = ? THEN 1 ELSE 0 END) as femmes, SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as recent', ['homme', 'femme', now()->subDays(30)])->first();
        $clients = Client::with('user')->when($data['search'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q->where('nom', 'like', '%'.$term.'%')->orWhere('prenom', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%')))->latest()->orderByDesc('id')->paginate(20)->withQueryString();

        return view('admin.clients', compact('clients', 'summary'));
    }

    public function supprimerClient(Client $client)
    {
        $nom = $client->prenom.' '.$client->nom;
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
        $admins = User::where('role', 'admin')->latest()->orderByDesc('id')->paginate(20)->withQueryString();

        return view('admin.administrateurs', compact('admins'));
    }

    public function storeAdministrateur(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'admin',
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
