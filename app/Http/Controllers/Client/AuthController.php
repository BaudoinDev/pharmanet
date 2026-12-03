<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\AdresseClient;
use App\Models\Client;
use App\Models\User;
use App\Services\GoogleMapsService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function inscriptionForm(): View
    {
        return view('client.auth.inscription');
    }

    public function inscription(Request $request, GoogleMapsService $maps): RedirectResponse
    {
        $request->validate([
            'prenom'         => ['required', 'string', 'max:100'],
            'nom'            => ['required', 'string', 'max:100'],
            'email'          => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'telephone'      => ['required', 'string', 'max:20'],
            'adresse'        => ['nullable', 'string', 'max:255'],
            'latitude'       => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'      => ['nullable', 'numeric', 'between:-180,180'],
            'date_naissance' => ['required', 'date', 'before:today'],
            'sexe'           => ['required', 'in:homme,femme'],
            'password'       => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name'     => $request->prenom . ' ' . $request->nom,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => 'client',
        ]);

        $adresseText = $request->adresse;
        $lat         = $request->latitude  ? (float) $request->latitude  : null;
        $lng         = $request->longitude ? (float) $request->longitude : null;

        // Server-side geocoding fallback if lat/lng not provided by the form
        if ($adresseText && (!$lat || !$lng)) {
            $coords = $maps->geocode($adresseText);
            if ($coords) {
                $lat         = $coords['lat'];
                $lng         = $coords['lng'];
                $adresseText = $coords['formatted_address'];
            }
        }

        $client = Client::create([
            'user_id'        => $user->id,
            'prenom'         => $request->prenom,
            'nom'            => $request->nom,
            'email'          => $request->email,
            'telephone'      => $request->telephone,
            'adresse'        => $adresseText,
            'date_naissance' => $request->date_naissance,
            'sexe'           => $request->sexe,
        ]);

        if ($adresseText) {
            AdresseClient::create([
                'client_id'      => $client->id,
                'adresse_text'   => $adresseText,
                'latitude'       => $lat,
                'longitude'      => $lng,
                'est_principale' => true,
            ]);
        }

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('client.dashboard');
    }

    public function connexionForm(): View
    {
        return view('client.auth.connexion');
    }

    public function connexion(Request $request): RedirectResponse
    {
        $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt(
            ['email' => $request->email, 'password' => $request->password],
            $request->boolean('remember')
        )) {
            if (Auth::user()->role !== 'client') {
                Auth::logout();
                $request->session()->invalidate();
                return back()->withErrors(['email' => 'Ce compte n\'appartient pas à un espace client.'])->onlyInput('email');
            }

            $request->session()->regenerate();
            return redirect()->route('client.dashboard');
        }

        return back()
            ->withErrors(['email' => 'Email ou mot de passe incorrect.'])
            ->onlyInput('email');
    }
}
