<?php

namespace Tests\Feature\Security;

use App\Models\Medicament;
use App\Models\Ordonnance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesReservationFixtures;
use Tests\TestCase;

class PrivateDocumentTest extends TestCase
{
    use CreatesReservationFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('private_documents');
    }

    public function test_prescriptions_are_stored_privately_and_downloads_are_scoped(): void
    {
        $client = $this->createClientProfile();
        $pharmacy = $this->createPharmacy();
        $medicine = Medicament::create(['nom' => 'Medicine']);
        $pharmacy->medicaments()->attach($medicine, ['stock' => 10, 'prix' => 1000]);
        $this->actingAs($client->user)->post(route('client.reservations.store'), [
            'pharmacie_id' => $pharmacy->id, 'medicaments' => [['id' => $medicine->id, 'quantite' => 1]],
            'ordonnance' => UploadedFile::fake()->create('prescription.pdf', 5, 'application/pdf'),
        ])->assertSessionHas('success');
        $prescription = Ordonnance::firstOrFail();
        Storage::disk('private_documents')->assertExists($prescription->fichier_path);
        Storage::disk('public')->assertMissing($prescription->fichier_path);
        $url = route('documents.ordonnance', $prescription);
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->createClientProfile()->user)->get($url)->assertForbidden();
        $this->actingAs($this->createPharmacy()->user)->get($url)->assertForbidden();
        $this->actingAs($pharmacy->user)->get($url)->assertOk();
        $pharmacy->update(['statut' => 'suspendue']);
        $this->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($url)->assertOk();
    }

    public function test_pharmacy_documents_are_private_and_not_exposed_to_other_pharmacies(): void
    {
        $this->post('/register-pharmacie', [
            'name' => 'Owner', 'nom' => 'Private Pharmacy', 'email' => 'private@example.test',
            'adresse' => 'Address', 'password' => 'password-123', 'password_confirmation' => 'password-123',
            'documents' => [UploadedFile::fake()->create('license.pdf', 5, 'application/pdf')],
        ])->assertSessionHasNoErrors();
        $owner = User::where('email', 'private@example.test')->firstOrFail();
        $pharmacy = $owner->pharmacie;
        $path = $pharmacy->documents[0];
        Storage::disk('private_documents')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
        $url = route('documents.pharmacie', [$pharmacy, 0]);
        $this->actingAs($owner)->get($url)->assertOk();
        $this->actingAs($this->createPharmacy()->user)->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($url)->assertOk();
    }

    public function test_existing_public_documents_can_be_privatised_without_overwrite_and_idempotently(): void
    {
        $client = $this->createClientProfile();
        $reservation = $this->createReservation($client, $this->createPharmacy());
        $path = 'ordonnances/old.pdf';
        Ordonnance::create(['client_id' => $client->id, 'reservation_id' => $reservation->id, 'fichier_path' => $path, 'statut' => 'EN_ATTENTE']);
        Storage::disk('public')->put($path, 'private-content');
        Storage::disk('public')->put('documents/orphan.pdf', 'orphan-content');
        $this->artisan('documents:privatize')->assertSuccessful();
        Storage::disk('public')->assertExists($path);
        Storage::disk('private_documents')->assertMissing($path);
        $this->artisan('documents:privatize', ['--apply' => true])->assertSuccessful();
        $this->assertSame('private-content', Storage::disk('private_documents')->get($path));
        Storage::disk('public')->assertMissing([$path, 'documents/orphan.pdf']);
        $this->artisan('documents:privatize', ['--apply' => true])->assertSuccessful();
    }

    public function test_conflicting_private_copy_never_causes_loss_of_the_public_original(): void
    {
        Storage::disk('public')->put('ordonnances/conflict.pdf', 'original');
        Storage::disk('private_documents')->put('ordonnances/conflict.pdf', 'different');
        $this->artisan('documents:privatize', ['--apply' => true])->assertFailed();
        $this->assertSame('original', Storage::disk('public')->get('ordonnances/conflict.pdf'));
        $this->assertSame('different', Storage::disk('private_documents')->get('ordonnances/conflict.pdf'));
    }

    public function test_invalid_stored_paths_cannot_escape_the_private_document_directory(): void
    {
        $client = $this->createClientProfile();
        $reservation = $this->createReservation($client, $this->createPharmacy());
        $prescription = Ordonnance::create(['client_id' => $client->id, 'reservation_id' => $reservation->id, 'fichier_path' => 'ordonnances/../../.env', 'statut' => 'EN_ATTENTE']);
        $this->actingAs($client->user)->get(route('documents.ordonnance', $prescription))->assertNotFound();
    }
}
