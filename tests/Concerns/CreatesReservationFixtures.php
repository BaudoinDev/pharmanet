<?php

namespace Tests\Concerns;

use App\Models\Client;
use App\Models\Pharmacie;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Str;

trait CreatesReservationFixtures
{
    protected function createClientProfile(): Client
    {
        $user = User::factory()->create(['role' => 'client']);

        return Client::create([
            'user_id' => $user->id, 'prenom' => 'Awa', 'nom' => 'Test', 'email' => $user->email,
            'telephone' => '0197000000', 'date_naissance' => '1990-01-01', 'sexe' => 'femme',
        ]);
    }

    protected function createPharmacy(array $attributes = []): Pharmacie
    {
        return Pharmacie::create($attributes + [
            'user_id' => User::factory()->create(['role' => 'pharmacie'])->id,
            'nom' => 'Pharmacie Test', 'adresse' => 'Adresse Test', 'statut' => 'acceptee', 'garde' => false,
        ]);
    }

    protected function createReservation(Client $client, Pharmacie $pharmacy, string $status = 'EN_ATTENTE'): Reservation
    {
        return Reservation::create([
            'client_id' => $client->id, 'pharmacie_id' => $pharmacy->id,
            'numero_reservation' => 'RES-TEST-'.Str::random(12), 'code_retrait' => Str::random(8),
            'date_reservation' => now(), 'date_limite_retrait' => now()->addDay(),
            'statut' => $status, 'mode_retrait' => 'PHARMACIE', 'sous_total' => 1250, 'total' => 1250,
        ]);
    }
}
