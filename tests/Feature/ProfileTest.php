<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesReservationFixtures;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use CreatesReservationFixtures, RefreshDatabase;

    public function test_client_profile_page_is_displayed_without_a_maps_key(): void
    {
        config(['googlemaps.api_key' => null]);
        $client = $this->createClientProfile();
        $this->actingAs($client->user)->get('/client/profil')->assertOk()->assertViewHas('client', fn ($profile) => $profile->is($client));
    }

    public function test_profile_information_can_be_updated_using_the_actual_route(): void
    {
        config(['googlemaps.api_key' => null]);
        $client = $this->createClientProfile();
        $this->actingAs($client->user)->put('/client/profil', $this->profileData())
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('clients', ['id' => $client->id, 'prenom' => 'Nouveau', 'nom' => 'Nom', 'sexe' => 'Homme', 'adresse' => 'Nouvelle adresse']);
        $this->assertSame('Nouveau Nom', $client->user->fresh()->name);
        Http::assertNothingSent();
    }

    public function test_password_can_be_changed_with_matching_confirmation(): void
    {
        config(['googlemaps.api_key' => null]);
        $client = $this->createClientProfile();
        $this->actingAs($client->user)->put('/client/profil', $this->profileData() + [
            'password' => 'new-password-123', 'password_confirmation' => 'new-password-123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-password-123', $client->user->fresh()->password));
    }

    public function test_invalid_password_confirmation_does_not_change_the_profile(): void
    {
        config(['googlemaps.api_key' => null]);
        $client = $this->createClientProfile();
        $this->actingAs($client->user)->put('/client/profil', $this->profileData() + [
            'password' => 'new-password-123', 'password_confirmation' => 'different-password',
        ])->assertSessionHasErrors('password');

        $this->assertSame('Awa', $client->fresh()->prenom);
        $this->assertTrue(Hash::check('password', $client->user->fresh()->password));
    }

    public function test_pharmacy_users_cannot_access_the_client_profile(): void
    {
        $pharmacy = $this->createPharmacy();
        $this->actingAs($pharmacy->user)->get('/client/profil')->assertRedirect(route('client.connexion'));
    }

    private function profileData(): array
    {
        return ['prenom' => 'Nouveau', 'nom' => 'Nom', 'telephone' => '0197000001', 'adresse' => 'Nouvelle adresse', 'date_naissance' => '1990-01-01', 'sexe' => 'homme'];
    }
}
