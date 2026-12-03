<?php

namespace Tests\Feature;

use App\Models\Medicament;
use App\Models\Ordonnance;
use App\Models\Reservation;
use App\Models\Vente;
use App\Services\Reservations\ReservationWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesReservationFixtures;
use Tests\TestCase;

class ReservationWorkflowTest extends TestCase
{
    use CreatesReservationFixtures, RefreshDatabase;

    private $client;

    private $pharmacy;

    private $medicine;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private_documents');
        $this->client = $this->createClientProfile();
        $this->pharmacy = $this->createPharmacy();
        $this->medicine = Medicament::create(['nom' => 'Workflow medicine', 'prescription_obligatoire' => false]);
        $this->pharmacy->medicaments()->attach($this->medicine, ['stock' => 5, 'prix' => 1250]);
        $this->actingAs($this->client->user);
    }

    private function payload(array $changes = []): array
    {
        return array_replace(['pharmacie_id' => $this->pharmacy->id, 'medicaments' => [['id' => $this->medicine->id, 'quantite' => 2]]], $changes);
    }

    private function checkout(array $changes = []): Reservation
    {
        $this->actingAs($this->client->user)->postJson(route('client.reservations.store'), $this->payload($changes))->assertCreated();

        return Reservation::latest('id')->firstOrFail();
    }

    private function stock(): int
    {
        return (int) DB::table('medicament_pharmacie')->where('pharmacie_id', $this->pharmacy->id)->where('medicament_id', $this->medicine->id)->value('stock');
    }

    private function ready(Reservation $reservation): void
    {
        $this->actingAs($this->pharmacy->user)->post(route('pharmacie.reservations.confirm', $reservation))->assertSessionHasNoErrors();
        $this->post(route('pharmacie.reservations.ready', $reservation))->assertSessionHasNoErrors();
        $this->assertSame('PRETE', $reservation->fresh()->statut);
    }

    public function test_checkout_reserves_stock_and_uses_server_prices(): void
    {
        $reservation = $this->checkout(['medicaments' => [['id' => $this->medicine->id, 'quantite' => 2, 'prix' => 1]], 'total' => 1]);
        $this->assertSame('2500.00', $reservation->total);
        $this->assertSame(3, $this->stock());
        $this->assertNotNull($reservation->stock_reserved_at);
        $this->assertNull($reservation->stock_released_at);
    }

    public function test_same_checkout_token_cannot_reserve_twice_or_be_reused_with_different_contents(): void
    {
        $payload = $this->payload(['request_token' => (string) Str::uuid()]);
        $first = $this->postJson(route('client.reservations.store'), $payload)->assertCreated()->json('redirect');
        $this->postJson(route('client.reservations.store'), $payload)->assertCreated()->assertJsonPath('redirect', $first);
        $this->assertDatabaseCount('reservations', 1);
        $this->assertSame(3, $this->stock());
        $payload['medicaments'][0]['quantite'] = 1;
        $this->postJson(route('client.reservations.store'), $payload)->assertUnprocessable();
        $this->assertSame(3, $this->stock());
    }

    public function test_a_second_client_cannot_overbook_the_remaining_stock(): void
    {
        $this->checkout(['medicaments' => [['id' => $this->medicine->id, 'quantite' => 3]]]);
        $this->actingAs($this->createClientProfile()->user)->postJson(route('client.reservations.store'), $this->payload(['medicaments' => [['id' => $this->medicine->id, 'quantite' => 3]]]))->assertUnprocessable();
        $this->assertDatabaseCount('reservations', 1);
        $this->assertSame(2, $this->stock());
    }

    public function test_invalid_or_duplicate_lines_are_rejected_instead_of_silently_skipped(): void
    {
        $otherMedicine = Medicament::create(['nom' => 'Outside inventory']);
        foreach ([[], [['id' => $this->medicine->id, 'quantite' => 1], ['id' => $this->medicine->id, 'quantite' => 1]], [['id' => $otherMedicine->id, 'quantite' => 1]], [['id' => $this->medicine->id, 'quantite' => 11]]] as $lines) {
            $this->postJson(route('client.reservations.store'), $this->payload(['medicaments' => $lines]))->assertUnprocessable();
        }
        $this->assertDatabaseCount('reservations', 0);
        $this->assertSame(5, $this->stock());
    }

    public function test_failure_on_a_later_line_rolls_back_stock_details_and_uploaded_file(): void
    {
        $other = Medicament::create(['nom' => 'No stock']);
        $this->pharmacy->medicaments()->attach($other, ['stock' => 0, 'prix' => 1000]);
        $this->postJson(route('client.reservations.store'), $this->payload(['medicaments' => [['id' => $this->medicine->id, 'quantite' => 2], ['id' => $other->id, 'quantite' => 1]], 'ordonnance' => UploadedFile::fake()->create('rx.pdf', 5, 'application/pdf')]))->assertUnprocessable();
        $this->assertDatabaseCount('reservations', 0);
        $this->assertDatabaseCount('detail_reservations', 0);
        $this->assertSame(5, $this->stock());
        $this->assertSame([], Storage::disk('private_documents')->allFiles());
    }

    public function test_missing_or_fractional_prices_and_missing_required_prescriptions_are_rejected(): void
    {
        foreach ([0, 1250.5] as $price) {
            $this->pharmacy->medicaments()->updateExistingPivot($this->medicine->id, ['prix' => $price]);
            $this->postJson(route('client.reservations.store'), $this->payload())->assertUnprocessable();
        }
        $this->pharmacy->medicaments()->updateExistingPivot($this->medicine->id, ['prix' => 1250]);
        $this->medicine->update(['prescription_obligatoire' => true]);
        $this->postJson(route('client.reservations.store'), $this->payload())->assertUnprocessable()->assertJsonValidationErrors('ordonnance');
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_cancellation_releases_stock_only_once_and_uses_fresh_state(): void
    {
        $reservation = $this->checkout();
        $workflow = app(ReservationWorkflow::class);
        $workflow->cancel($reservation, $this->client->user, 'Changed plans');
        $workflow->cancel($reservation, $this->client->user, 'Repeated request');
        $this->assertSame(5, $this->stock());
        $this->assertNotNull($reservation->fresh()->stock_released_at);
        $this->assertSame('ANNULEE', $reservation->fresh()->statut);
    }

    public function test_expiration_does_not_invent_stock_for_legacy_reservations_or_repeat_release(): void
    {
        $current = $this->checkout();
        $legacy = $this->createReservation($this->client, $this->pharmacy);
        $legacy->details()->create(['medicament_id' => $this->medicine->id, 'nom_medicament' => $this->medicine->nom, 'quantite' => 4, 'prix_unitaire' => 1250, 'sous_total' => 5000]);
        foreach ([$current, $legacy] as $reservation) {
            $reservation->update(['date_limite_retrait' => now()->subMinute()]);
        }
        $this->artisan('reservations:expire')->assertSuccessful();
        $this->artisan('reservations:expire')->assertSuccessful();
        $this->assertSame(5, $this->stock());
        $this->assertSame('EXPIREE', $current->fresh()->statut);
        $this->assertSame('EXPIREE', $legacy->fresh()->statut);
        $this->assertNull($legacy->fresh()->stock_released_at);
    }

    public function test_paid_reservations_keep_their_stock_after_the_deadline(): void
    {
        $reservation = $this->checkout();
        $reservation->update(['statut' => 'PRETE', 'paiement_statut' => 'PAYEE', 'date_limite_retrait' => now()->subMinute()]);
        $this->artisan('reservations:expire')->assertSuccessful();
        $this->assertSame('PRETE', $reservation->fresh()->statut);
        $this->assertSame(3, $this->stock());
        $this->actingAs($this->client->user)->postJson(route('client.reservations.cancel', $reservation))->assertUnprocessable();
        $this->actingAs($this->pharmacy->user)->post(route('pharmacie.reservations.complete', $reservation), ['code_retrait' => $reservation->code_retrait])->assertSessionHasNoErrors();
        $this->assertSame('KKIAPAY', Vente::firstOrFail()->mode_paiement);
    }

    public function test_completion_is_atomic_idempotent_and_attributed_to_the_authenticated_owner(): void
    {
        $reservation = $this->checkout();
        $this->ready($reservation);
        $data = ['code_retrait' => $reservation->code_retrait, 'mode_paiement' => 'ESPECES'];
        $url = route('pharmacie.reservations.complete', $reservation);
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('ventes', 1);
        $sale = Vente::firstOrFail();
        $this->assertSame($this->pharmacy->user_id, $sale->enregistre_par_user_id);
        $this->assertNull($sale->utilisateur_id);
        $this->assertSame('RETIREE', $reservation->fresh()->statut);
        $this->assertSame(3, $this->stock());
    }

    public function test_wrong_pickup_code_and_forged_online_payment_never_create_a_sale(): void
    {
        $reservation = $this->checkout();
        $this->ready($reservation);
        $url = route('pharmacie.reservations.complete', $reservation);
        $this->postJson($url, ['code_retrait' => 'wrong', 'mode_paiement' => 'ESPECES'])->assertUnprocessable();
        $this->postJson($url, ['code_retrait' => $reservation->code_retrait, 'mode_paiement' => 'KKIAPAY'])->assertUnprocessable();
        $this->assertDatabaseCount('ventes', 0);
        $this->assertSame('PRETE', $reservation->fresh()->statut);
        $this->assertSame(3, $this->stock());
    }

    public function test_prepaid_completion_records_kkiapay_without_a_second_collection(): void
    {
        $reservation = $this->checkout();
        $this->ready($reservation);
        $reservation->update(['paiement_statut' => 'PAYEE']);
        $this->post(route('pharmacie.reservations.complete', $reservation), ['code_retrait' => $reservation->code_retrait, 'mode_paiement' => 'ESPECES'])->assertSessionHasNoErrors();
        $this->assertSame('KKIAPAY', Vente::firstOrFail()->mode_paiement);
        $this->assertSame(3, $this->stock());
    }

    public function test_expired_unpaid_reservations_cannot_be_confirmed_prepared_or_collected(): void
    {
        $reservation = $this->checkout();
        $reservation->update(['date_limite_retrait' => now()->subMinute()]);
        $this->actingAs($this->pharmacy->user)->postJson(route('pharmacie.reservations.confirm', $reservation))->assertUnprocessable();
        $reservation->update(['statut' => 'CONFIRMEE']);
        $this->postJson(route('pharmacie.reservations.ready', $reservation))->assertUnprocessable();
        $reservation->update(['statut' => 'PRETE']);
        $this->postJson(route('pharmacie.reservations.complete', $reservation), ['code_retrait' => $reservation->code_retrait, 'mode_paiement' => 'ESPECES'])->assertUnprocessable();
        $this->assertDatabaseCount('ventes', 0);
    }

    public function test_held_inventory_cannot_be_detached_until_the_reservation_is_closed(): void
    {
        $reservation = $this->checkout();
        $this->actingAs($this->pharmacy->user)->deleteJson(route('pharmacie.medicaments.destroy', $this->medicine))->assertUnprocessable();
        app(ReservationWorkflow::class)->cancel($reservation, $this->client->user, 'Cancel');
        $this->delete(route('pharmacie.medicaments.destroy', $this->medicine))->assertRedirect();
        $this->assertDatabaseMissing('medicament_pharmacie', ['medicament_id' => $this->medicine->id, 'pharmacie_id' => $this->pharmacy->id]);
    }

    public function test_prescription_review_is_required_before_ready_and_is_visible_to_the_client(): void
    {
        $this->medicine->update(['prescription_obligatoire' => true]);
        $reservation = $this->checkout(['ordonnance' => UploadedFile::fake()->create('rx.pdf', 5, 'application/pdf')]);
        $prescription = $reservation->ordonnance;
        $this->actingAs($this->pharmacy->user)->post(route('pharmacie.reservations.confirm', $reservation))->assertSessionHasNoErrors();
        $this->postJson(route('pharmacie.reservations.ready', $reservation))->assertUnprocessable();
        $this->post(route('pharmacie.ordonnances.review', $prescription), ['statut' => 'VALIDEE', 'nom_medecin' => 'Doctor Test', 'date_prescription' => today()->toDateString(), 'validite_jours' => '30'])->assertSessionHasNoErrors();
        $this->assertSame($this->pharmacy->user_id, $prescription->fresh()->revue_par_user_id);
        $this->post(route('pharmacie.reservations.ready', $reservation))->assertSessionHasNoErrors();
        $this->actingAs($this->client->user)->get(route('client.ordonnances'))->assertOk()->assertSee('Validée')->assertSee($reservation->numero_reservation);
    }

    public function test_refusal_requires_a_reason_and_allows_private_resubmission(): void
    {
        $reservation = $this->checkout(['ordonnance' => UploadedFile::fake()->create('rx.pdf', 5, 'application/pdf')]);
        $prescription = $reservation->ordonnance;
        $this->actingAs($this->pharmacy->user)->postJson(route('pharmacie.ordonnances.review', $prescription), ['statut' => 'REFUSEE'])->assertUnprocessable();
        $this->post(route('pharmacie.ordonnances.review', $prescription), ['statut' => 'REFUSEE', 'motif_refus' => 'Document illisible'])->assertSessionHasNoErrors();
        $oldPath = $prescription->fichier_path;
        $this->actingAs($this->client->user)->get(route('client.ordonnances'))->assertSee('Document illisible');
        $this->post(route('client.ordonnances.upload'), ['reservation_id' => $reservation->id, 'fichier' => UploadedFile::fake()->create('new.pdf', 5, 'application/pdf')])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('ordonnances', 1);
        $this->assertSame('EN_ATTENTE', $prescription->fresh()->statut);
        $this->assertNull($prescription->fresh()->revue_par_user_id);
        Storage::disk('private_documents')->assertMissing($oldPath);
        Storage::disk('private_documents')->assertExists($prescription->fresh()->fichier_path);
    }

    public function test_other_clients_and_pharmacies_cannot_submit_or_review_someone_elses_document(): void
    {
        $reservation = $this->checkout(['ordonnance' => UploadedFile::fake()->create('rx.pdf', 5, 'application/pdf')]);
        $this->actingAs($this->createClientProfile()->user)->post(route('client.ordonnances.upload'), ['reservation_id' => $reservation->id, 'fichier' => UploadedFile::fake()->create('new.pdf', 5, 'application/pdf')])->assertForbidden();
        $this->actingAs($this->createPharmacy()->user)->postJson(route('pharmacie.ordonnances.review', $reservation->ordonnance), ['statut' => 'REFUSEE', 'motif_refus' => 'No'])->assertForbidden();
        $this->get(route('pharmacie.ordonnances'))->assertOk()->assertDontSee($reservation->numero_reservation);
    }

    public function test_missing_expired_or_already_reviewed_documents_cannot_be_approved(): void
    {
        $reservation = $this->checkout(['ordonnance' => UploadedFile::fake()->create('rx.pdf', 5, 'application/pdf')]);
        $document = $reservation->ordonnance;
        $data = ['statut' => 'VALIDEE', 'nom_medecin' => 'Doctor', 'date_prescription' => today()->subDays(10)->toDateString(), 'validite_jours' => 1];
        $this->actingAs($this->pharmacy->user)->postJson(route('pharmacie.ordonnances.review', $document), $data)->assertUnprocessable();
        $this->assertSame('EN_ATTENTE', $document->fresh()->statut);
        Storage::disk('private_documents')->delete($document->fichier_path);
        $data['date_prescription'] = today()->toDateString();
        $this->postJson(route('pharmacie.ordonnances.review', $document), $data)->assertUnprocessable();
        $document->update(['statut' => 'REFUSEE']);
        $this->postJson(route('pharmacie.ordonnances.review', $document), ['statut' => 'REFUSEE', 'motif_refus' => 'Changed'])->assertUnprocessable();
    }

    public function test_payment_initialization_cannot_bypass_prescription_review(): void
    {
        config(['services.kkiapay' => ['public_key' => 'test', 'private_key' => 'test', 'secret_key' => 'test', 'webhook_secret' => 'test']]);
        $reservation = $this->checkout();
        $reservation->update(['statut' => 'PRETE']);
        $this->medicine->update(['prescription_obligatoire' => true]);
        $this->postJson(route('client.reservations.payment.prepare', $reservation))->assertUnprocessable()->assertJsonValidationErrors('ordonnance');
        Http::assertNothingSent();
        $this->assertNull($reservation->fresh()->paiement_reference);
    }

    public function test_repeated_expiry_checks_do_not_mutate_the_prescription_date(): void
    {
        $document = new Ordonnance(['date_prescription' => today()->subDays(30), 'validite_jours' => 90]);
        $original = $document->date_prescription->toDateString();
        $this->assertFalse($document->estExpiree());
        $this->assertFalse($document->estExpiree());
        $this->assertSame($original, $document->date_prescription->toDateString());
    }

    public function test_legacy_null_payment_status_still_expires_without_creating_stock(): void
    {
        $reservation = $this->createReservation($this->client, $this->pharmacy);
        $reservation->update(['paiement_statut' => null, 'date_limite_retrait' => now()->subMinute()]);
        $this->artisan('reservations:expire')->assertSuccessful();
        $this->assertSame('EXPIREE', $reservation->fresh()->statut);
        $this->assertSame(5, $this->stock());
    }

    public function test_inventory_import_skips_negative_stock_and_fractional_prices(): void
    {
        $file = UploadedFile::fake()->createWithContent('inventory.csv', "nom,prix,stock\nInvalid stock,1250,-3\nFractional price,100.50,2\nValid import,1200,5\n");
        $this->actingAs($this->pharmacy->user)->post(route('pharmacie.medicaments.importer'), ['fichier' => $file])->assertSessionHas('import_skipped', '2 ligne(s) ignorée(s).');
        $this->assertDatabaseMissing('medicaments', ['nom' => 'Invalid stock']);
        $this->assertDatabaseMissing('medicaments', ['nom' => 'Fractional price']);
        $this->assertDatabaseHas('medicaments', ['nom' => 'Valid import']);
    }

    public function test_a_stale_client_cannot_cancel_after_the_pharmacy_has_prepared_the_order(): void
    {
        $reservation = $this->checkout();
        $this->ready($reservation);
        $this->actingAs($this->client->user)->postJson(route('client.reservations.cancel', $reservation))->assertUnprocessable();
        $this->assertSame('PRETE', $reservation->fresh()->statut);
        $this->assertSame(3, $this->stock());
    }

    public function test_approved_prescriptions_cannot_be_replaced_or_reviewed_twice(): void
    {
        $reservation = $this->checkout(['ordonnance' => UploadedFile::fake()->create('rx.pdf', 5, 'application/pdf')]);
        $document = $reservation->ordonnance;
        $this->actingAs($this->pharmacy->user)->post(route('pharmacie.ordonnances.review', $document), ['statut' => 'VALIDEE', 'nom_medecin' => 'Doctor', 'date_prescription' => today()->toDateString(), 'validite_jours' => '30'])->assertSessionHasNoErrors();
        $this->postJson(route('pharmacie.ordonnances.review', $document), ['statut' => 'REFUSEE', 'motif_refus' => 'Repeated decision'])->assertUnprocessable();
        $this->actingAs($this->client->user)->postJson(route('client.ordonnances.upload'), ['reservation_id' => $reservation->id, 'fichier' => UploadedFile::fake()->create('replacement.pdf', 5, 'application/pdf')])->assertUnprocessable();
        $this->assertCount(1, Storage::disk('private_documents')->allFiles());
        $this->assertSame('VALIDEE', $document->fresh()->statut);
    }

    public function test_legacy_approvals_without_a_prescription_date_require_a_new_review(): void
    {
        $this->medicine->update(['prescription_obligatoire' => true]);
        $reservation = $this->checkout(['ordonnance' => UploadedFile::fake()->create('rx.pdf', 5, 'application/pdf')]);
        $document = $reservation->ordonnance;
        $document->update(['statut' => 'VALIDEE']);
        $this->actingAs($this->pharmacy->user)->post(route('pharmacie.reservations.confirm', $reservation))->assertSessionHasNoErrors();
        $this->postJson(route('pharmacie.reservations.ready', $reservation))->assertUnprocessable();
        $this->post(route('pharmacie.ordonnances.review', $document), ['statut' => 'VALIDEE', 'nom_medecin' => 'Doctor', 'date_prescription' => today()->toDateString(), 'validite_jours' => '30'])->assertSessionHasNoErrors();
        $this->post(route('pharmacie.reservations.ready', $reservation))->assertSessionHasNoErrors();
        $this->assertSame('PRETE', $reservation->fresh()->statut);
    }
}
