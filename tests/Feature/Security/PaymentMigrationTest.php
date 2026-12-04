<?php

namespace Tests\Feature\Security;

use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesReservationFixtures;
use Tests\TestCase;

class PaymentMigrationTest extends TestCase
{
    use CreatesReservationFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh', ['--force' => true])->assertSuccessful();
    }

    protected function tearDown(): void
    {
        RefreshDatabaseState::$migrated = false;
        parent::tearDown();
    }

    public function test_legacy_paid_transactions_are_imported_without_reusing_them(): void
    {
        $reservation = $this->createReservation($this->createClientProfile(), $this->createPharmacy(), 'PRETE');
        $reservation->forceFill(['paiement_statut' => 'PAYEE', 'kkiapay_transaction_id' => 'legacy-transaction', 'paiement_date' => now()])->save();
        $migration = require database_path('migrations/2026_12_03_000002_create_verified_payments_table.php');
        $migration->down();
        $migration->up();
        $this->assertDatabaseHas('verified_payments', ['transaction_id' => 'legacy-transaction', 'reservation_id' => $reservation->id, 'amount' => 1250]);
    }

    public function test_duplicate_legacy_payments_stop_migration_without_selecting_an_arbitrary_owner(): void
    {
        $reservation = $this->createReservation($this->createClientProfile(), $this->createPharmacy(), 'PRETE');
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
}
