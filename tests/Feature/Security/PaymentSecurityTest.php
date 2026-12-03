<?php

namespace Tests\Feature\Security;

use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesReservationFixtures;
use Tests\TestCase;

class PaymentSecurityTest extends TestCase
{
    use CreatesReservationFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.kkiapay' => ['public_key' => 'test-public', 'private_key' => 'test-private', 'secret_key' => 'test-secret', 'webhook_secret' => 'test-webhook', 'sandbox' => true]]);
    }

    private function readyReservation(): Reservation
    {
        $client = $this->createClientProfile();
        $reservation = $this->createReservation($client, $this->createPharmacy(), 'PRETE');
        $medicine = \App\Models\Medicament::create(['nom' => 'Payment medicine '.\Illuminate\Support\Str::random(8)]);
        $reservation->pharmacie->medicaments()->attach($medicine, ['stock' => 5, 'prix' => 1250]);
        $reservation->details()->create(['medicament_id' => $medicine->id, 'nom_medicament' => $medicine->nom, 'quantite' => 1, 'prix_unitaire' => 1250, 'sous_total' => 1250, 'necessite_ordonnance' => false]);
        $this->actingAs($client->user)->postJson(route('client.reservations.payment.prepare', $reservation))->assertOk()->assertJsonPath('amount', 1250);

        return $reservation->fresh();
    }

    private function verification(Reservation $reservation, array $changes = []): array
    {
        return array_replace([
            'status' => 'SUCCESS', 'transactionId' => 'transaction-test', 'amount' => 1250,
            'currency' => 'XOF', 'stateData' => json_encode(['reservation_id' => $reservation->id, 'payment_reference' => $reservation->paiement_reference]),
        ], $changes);
    }

    public function test_verified_payment_is_bound_to_the_reservation_and_idempotent(): void
    {
        $reservation = $this->readyReservation();
        Http::fake(['api-sandbox.kkiapay.me/*' => Http::response($this->verification($reservation))]);
        $url = route('client.reservations.payer', $reservation);
        $this->postJson($url, ['transaction_id' => 'transaction-test'])->assertOk();
        $reservation->update(['date_limite_retrait' => now()->subMinute()]);
        $this->postJson($url, ['transaction_id' => 'transaction-test'])->assertOk();

        $this->assertDatabaseCount('verified_payments', 1);
        $this->assertDatabaseHas('verified_payments', ['reservation_id' => $reservation->id, 'transaction_id' => 'transaction-test', 'amount' => 1250, 'currency' => 'XOF', 'sandbox' => true]);
        $this->assertSame('PAYEE', $reservation->fresh()->paiement_statut);
        Http::assertSent(fn ($request) => $request->method() === 'POST' && $request->url() === 'https://api-sandbox.kkiapay.me/api/v1/transactions/status'
            && $request->hasHeader('X-API-KEY', 'test-public') && $request->hasHeader('X-PRIVATE-KEY', 'test-private') && $request->hasHeader('X-SECRET-KEY', 'test-secret') && $request['transactionId'] === 'transaction-test');
    }

    #[DataProvider('invalidAmounts')]
    public function test_missing_or_incorrect_amounts_never_mark_a_reservation_paid(mixed $amount): void
    {
        $reservation = $this->readyReservation();
        Http::fake(['*' => Http::response($this->verification($reservation, ['amount' => $amount]))]);
        $this->postJson(route('client.reservations.payer', $reservation), ['transaction_id' => 'transaction-test'])->assertStatus(422);
        $this->assertDatabaseCount('verified_payments', 0);
        $this->assertFalse($reservation->fresh()->estPayee());
    }

    public static function invalidAmounts(): array
    {
        return [[null], [0], [1249], [1251], ['1250.01'], ['not-a-number']];
    }

    #[DataProvider('invalidVerificationFields')]
    public function test_incoherent_verification_responses_are_rejected(array $changes): void
    {
        $reservation = $this->readyReservation();
        Http::fake(['*' => Http::response($this->verification($reservation, $changes))]);
        $this->postJson(route('client.reservations.payer', $reservation), ['transaction_id' => 'transaction-test'])->assertStatus(422);
        $this->assertDatabaseCount('verified_payments', 0);
    }

    public static function invalidVerificationFields(): array
    {
        return [[['currency' => 'EUR']], [['transactionId' => 'different']], [['status' => 'PENDING']], [['stateData' => null]], [['stateData' => '{"reservation_id":1,"payment_reference":"wrong"}']]];
    }

    public function test_one_transaction_cannot_pay_another_reservation(): void
    {
        $reservation = $this->readyReservation();
        $other = $this->createReservation($reservation->client, $reservation->pharmacie, 'PRETE');
        $other->details()->create($reservation->details()->firstOrFail()->only(['medicament_id', 'nom_medicament', 'quantite', 'prix_unitaire', 'sous_total', 'necessite_ordonnance']));
        $this->postJson(route('client.reservations.payment.prepare', $other))->assertOk();
        Http::fake(['*' => Http::response($this->verification($reservation))]);
        $this->postJson(route('client.reservations.payer', $reservation), ['transaction_id' => 'transaction-test'])->assertOk();
        $this->postJson(route('client.reservations.payer', $other), ['transaction_id' => 'transaction-test'])->assertStatus(422);
        $this->assertFalse($other->fresh()->estPayee());
        $this->assertDatabaseCount('verified_payments', 1);
    }

    public function test_previously_consumed_transactions_remain_blocked_even_if_provider_metadata_is_incoherent(): void
    {
        $reservation = $this->readyReservation();
        $other = $this->createReservation($reservation->client, $reservation->pharmacie, 'PRETE');
        DB::table('verified_payments')->insert(['reservation_id' => $other->id, 'transaction_id' => 'transaction-test', 'amount' => 1250, 'currency' => 'XOF', 'verified_at' => now()]);
        Http::fake(['*' => Http::response($this->verification($reservation))]);
        $this->postJson(route('client.reservations.payer', $reservation), ['transaction_id' => 'transaction-test'])->assertStatus(409);
        $this->assertFalse($reservation->fresh()->estPayee());
    }

    public function test_missing_credentials_prevent_opening_a_payment(): void
    {
        $client = $this->createClientProfile();
        $reservation = $this->createReservation($client, $this->createPharmacy(), 'PRETE');
        config(['services.kkiapay.secret_key' => '']);
        $this->actingAs($client->user)->postJson(route('client.reservations.payment.prepare', $reservation))->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_network_errors_do_not_overwrite_payment_state_or_record_an_unverified_transaction(): void
    {
        $reservation = $this->readyReservation();
        Http::fake(fn () => throw new ConnectionException('sensitive upstream detail'));
        $this->postJson(route('client.reservations.payer', $reservation), ['transaction_id' => 'transaction-test'])
            ->assertStatus(502)->assertDontSee('sensitive upstream detail');
        $this->assertNull($reservation->fresh()->kkiapay_transaction_id);
        $this->assertDatabaseCount('verified_payments', 0);
    }

    public function test_unsigned_webhooks_are_rejected_before_any_api_call(): void
    {
        $this->postJson(route('webhooks.kkiapay'), ['transactionId' => 'transaction-test'])->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_signed_webhook_uses_the_same_verification_and_is_idempotent(): void
    {
        $reservation = $this->readyReservation();
        Http::fake(['*' => Http::response($this->verification($reservation))]);
        $payload = ['transactionId' => 'transaction-test', 'event' => 'transaction.success', 'amount' => 1];
        $this->withHeader('x-kkiapay-secret', 'test-webhook')->postJson(route('webhooks.kkiapay'), $payload)->assertOk();
        $this->postJson(route('webhooks.kkiapay'), $payload)->assertOk();
        $this->assertDatabaseCount('verified_payments', 1);
        $this->assertTrue($reservation->fresh()->estPayee());
    }

    public function test_expired_reservations_and_wrong_verified_amounts_are_rejected_by_webhook(): void
    {
        $reservation = $this->readyReservation();
        $reservation->update(['statut' => 'EXPIREE']);
        Http::fake(['*' => Http::response($this->verification($reservation))]);
        $this->withHeader('x-kkiapay-secret', 'test-webhook')->postJson(route('webhooks.kkiapay'), ['transactionId' => 'transaction-test'])->assertStatus(422);
        $this->assertFalse($reservation->fresh()->estPayee());
        $this->assertDatabaseCount('verified_payments', 0);
    }

    public function test_expired_deadlines_cannot_start_a_payment_even_before_the_scheduler_runs(): void
    {
        $reservation = $this->readyReservation();
        $reservation->update(['date_limite_retrait' => now()->subMinute()]);
        $this->postJson(route('client.reservations.payment.prepare', $reservation))->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_valid_but_wrong_reference_is_rejected(): void
    {
        $reservation = $this->readyReservation();
        Http::fake(['*' => Http::response($this->verification($reservation, ['stateData' => ['reservation_id' => $reservation->id, 'payment_reference' => (string) Str::uuid()]]))]);
        $this->postJson(route('client.reservations.payer', $reservation), ['transaction_id' => 'transaction-test'])->assertStatus(422);
        $this->assertDatabaseCount('verified_payments', 0);
    }

    public function test_webhook_cannot_accept_a_verified_but_insufficient_amount(): void
    {
        $reservation = $this->readyReservation();
        Http::fake(['*' => Http::response($this->verification($reservation, ['amount' => 1]))]);
        $this->withHeader('x-kkiapay-secret', 'test-webhook')->postJson(route('webhooks.kkiapay'), ['transactionId' => 'transaction-test'])->assertStatus(422);
        $this->assertDatabaseCount('verified_payments', 0);
    }

    public function test_live_mode_uses_the_live_verification_endpoint(): void
    {
        config(['services.kkiapay.sandbox' => false]);
        $reservation = $this->readyReservation();
        Http::fake(['api.kkiapay.me/*' => Http::response($this->verification($reservation))]);
        $this->postJson(route('client.reservations.payer', $reservation), ['transaction_id' => 'transaction-test'])->assertOk();
        Http::assertSent(fn ($request) => $request->url() === 'https://api.kkiapay.me/api/v1/transactions/status');
        $this->assertDatabaseHas('verified_payments', ['reservation_id' => $reservation->id, 'sandbox' => false]);
    }

    public function test_legacy_paid_transactions_are_imported_without_reusing_them(): void
    {
        $reservation = $this->readyReservation();
        $reservation->forceFill(['paiement_statut' => 'PAYEE', 'kkiapay_transaction_id' => 'legacy-transaction', 'paiement_date' => now()])->save();
        $migration = require database_path('migrations/2026_12_03_000002_create_verified_payments_table.php');
        $migration->down();
        $migration->up();
        $this->assertDatabaseHas('verified_payments', ['transaction_id' => 'legacy-transaction', 'reservation_id' => $reservation->id, 'amount' => 1250]);
    }

    public function test_duplicate_legacy_payments_stop_migration_without_selecting_an_arbitrary_owner(): void
    {
        $reservation = $this->readyReservation();
        $other = $this->createReservation($reservation->client, $reservation->pharmacie, 'PRETE');
        foreach ([$reservation, $other] as $row) {
            $row->forceFill(['paiement_statut' => 'PAYEE', 'kkiapay_transaction_id' => 'duplicate-legacy'])->save();
        }
        $migration = require database_path('migrations/2026_12_03_000002_create_verified_payments_table.php');
        $migration->down();
        try {
            $migration->up();
            $this->fail('Duplicate paid transactions must stop the migration.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Réconcilier', $exception->getMessage());
        }
        $this->assertFalse(Schema::hasTable('verified_payments'));
        $this->assertSame(2, Reservation::where('kkiapay_transaction_id', 'duplicate-legacy')->count());
    }
    public function test_confirmation_cannot_bypass_a_new_prescription_requirement(): void
    {
        $reservation = $this->readyReservation();
        $reservation->details()->firstOrFail()->medicament->update(['prescription_obligatoire' => true]);
        Http::fake(['*' => Http::response($this->verification($reservation))]);
        $this->postJson(route('client.reservations.payer', $reservation), ['transaction_id' => 'transaction-test'])->assertUnprocessable()->assertJsonValidationErrors('ordonnance');
        $this->assertDatabaseCount('verified_payments', 0);
        $this->assertFalse($reservation->fresh()->estPayee());
    }

}
