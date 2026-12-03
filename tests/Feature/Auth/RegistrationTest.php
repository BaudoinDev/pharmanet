<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('clientRegistrationPaths')]
    public function test_clients_can_register_with_the_current_form(string $path): void
    {
        config(['googlemaps.api_key' => null]);
        $this->get($path)->assertOk();

        $this->post($path, [
            'prenom' => 'Awa', 'nom' => 'Test', 'email' => 'awa@example.test',
            'telephone' => '0197000000', 'date_naissance' => '1990-01-01',
            'sexe' => 'femme', 'password' => 'password-123', 'password_confirmation' => 'password-123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('client.dashboard', absolute: false));

        $user = User::where('email', 'awa@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('clients', ['user_id' => $user->id, 'prenom' => 'Awa', 'nom' => 'Test', 'sexe' => 'Femme']);
        $this->get(route('client.dashboard'))->assertOk();
    }

    public static function clientRegistrationPaths(): array
    {
        return [['/register'], ['/client/inscription']];
    }

    public function test_incomplete_registration_does_not_create_a_user(): void
    {
        $this->post('/register', ['email' => 'awa@example.test'])->assertSessionHasErrors(['prenom', 'nom', 'password']);
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_pharmacy_registration_creates_a_pending_application(): void
    {
        $this->get('/register-pharmacie')->assertOk();
        $this->post('/register-pharmacie', [
            'name' => 'Responsable Test', 'nom' => 'Pharmacie Test',
            'email' => 'pharmacie@example.test', 'adresse' => 'Adresse Test',
            'password' => 'password-123', 'password_confirmation' => 'password-123',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login', absolute: false));

        $user = User::where('email', 'pharmacie@example.test')->firstOrFail();
        $this->assertDatabaseHas('pharmacies', ['user_id' => $user->id, 'nom' => 'Pharmacie Test', 'statut' => 'en_attente']);
        $this->assertGuest();
    }
}
