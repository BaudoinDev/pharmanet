<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\AdresseClient;
use App\Models\Ordonnance;
use App\Models\Reservation;
use App\Services\GoogleMapsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    private function client()
    {
        return \App\Models\Client::where('user_id', Auth::id())
            ->orWhere('email', Auth::user()->email)
            ->first();
    }

    public function dashboard(): View
    {
        $client   = $this->client();
        $commandes = $client ? $client->commandes()->with('pharmacie')->latest()->take(5)->get() : collect();

        $stats = [
            'total'       => $client ? $client->commandes()->count() : 0,
            'en_attente'  => $client ? $client->commandes()->where('statut', Reservation::STATUT_EN_ATTENTE)->count() : 0,
            'terminees'   => $client ? $client->commandes()->where('statut', Reservation::STATUT_RETIREE)->count() : 0,
            'ordonnances' => $client ? $client->ordonnances()->where('statut', Ordonnance::STATUT_EN_ATTENTE)->count() : 0,
        ];

        $ordonnances = $client ? $client->ordonnances()->latest()->take(5)->get() : collect();

        return view('client.dashbordClient', compact('stats', 'commandes', 'ordonnances'));
    }

    public function profil(): View
    {
        $client          = $this->client();
        $adressePrincipale = $client?->adressePrincipale;

        return view('client.profil', compact('client', 'adressePrincipale'));
    }

    public function updateProfil(Request $request, GoogleMapsService $maps): RedirectResponse
    {
        $client = $this->client();
        $user   = Auth::user();

        $request->validate([
            'prenom'         => ['required', 'string', 'max:100'],
            'nom'            => ['required', 'string', 'max:100'],
            'telephone'      => ['required', 'string', 'max:20'],
            'adresse'        => ['nullable', 'string', 'max:255'],
            'latitude'       => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'      => ['nullable', 'numeric', 'between:-180,180'],
            'date_naissance' => ['required', 'date'],
            'sexe'           => ['required', 'in:homme,femme'],
            'password'       => ['nullable', 'confirmed', 'min:8'],
        ]);

        $adresseText = $request->adresse;
        $lat         = $request->latitude  ? (float) $request->latitude  : null;
        $lng         = $request->longitude ? (float) $request->longitude : null;

        // Geocode if address changed and no coords provided
        $oldAdresse = $client?->adresse;
        if ($adresseText && $adresseText !== $oldAdresse && (!$lat || !$lng)) {
            $coords = $maps->geocode($adresseText);
            if ($coords) {
                $lat         = $coords['lat'];
                $lng         = $coords['lng'];
                $adresseText = $coords['formatted_address'];
            }
        }

        $client->update([
            'prenom'         => $request->prenom,
            'nom'            => $request->nom,
            'telephone'      => $request->telephone,
            'adresse'        => $adresseText,
            'date_naissance' => $request->date_naissance,
            'sexe'           => $request->sexe,
        ]);

        $user->update(['name' => $request->prenom . ' ' . $request->nom]);

        if ($request->filled('password')) {
            $user->update(['password' => Hash::make($request->password)]);
        }

        // Update or create geocoded address if address changed
        if ($adresseText && $adresseText !== $oldAdresse && $lat && $lng) {
            AdresseClient::where('client_id', $client->id)->update(['est_principale' => false]);
            AdresseClient::create([
                'client_id'      => $client->id,
                'adresse_text'   => $adresseText,
                'latitude'       => $lat,
                'longitude'      => $lng,
                'est_principale' => true,
            ]);
        }

        return back()->with('success', 'Profil mis à jour avec succès.');
    }
}
