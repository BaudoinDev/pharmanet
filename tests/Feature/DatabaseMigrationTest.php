<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() === 'mysql') {
            $this->artisan('db:wipe', ['--force' => true])->assertSuccessful();
            \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
        }
    }

    protected function tearDown(): void
    {
        \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
        parent::tearDown();
    }

    public function test_a_fresh_database_can_migrate_rollback_and_migrate_again(): void
    {
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->assertTrue(Schema::hasTable('reservations'));
        $this->assertTrue(Schema::hasColumn('reservations', 'paiement_statut'));
        $this->assertFalse(Schema::hasColumn('reservations', 'montant_total'));
        $this->artisan('migrate:rollback', ['--force' => true])->assertSuccessful();
        $this->assertFalse(Schema::hasTable('users'));
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->assertTrue(Schema::hasTable('detail_reservations'));
    }

    public function test_upgrading_existing_orders_preserves_their_lines_and_amounts(): void
    {
        $legacyPaths = [
            '0001_01_01_000000_create_users_table.php',
            '2026_05_05_160744_create_clients_table.php',
            '2026_05_05_160745_create_categories_table.php',
            '2026_05_05_160745_create_pharmacies_table.php',
            '2026_05_05_160746_create_commandes_table.php',
            '2026_05_05_160746_create_medicaments_table.php',
            '2026_05_05_160754_create_ligne_commandes_table.php',
        ];
        $this->artisan('migrate', ['--force' => true, '--path' => array_map(fn ($file) => 'database/migrations/'.$file, $legacyPaths)])->assertSuccessful();

        $date = '2025-05-01 10:00:00';
        $userId = DB::table('users')->insertGetId(['name' => 'Responsable', 'email' => 'pharmacy@example.test', 'password' => 'test', 'role' => 'pharmacie']);
        $clientId = DB::table('clients')->insertGetId(['nom' => 'Test', 'prenom' => 'Awa', 'email' => 'client@example.test']);
        $pharmacyId = DB::table('pharmacies')->insertGetId(['user_id' => $userId, 'nom' => 'Pharmacie', 'adresse' => 'Adresse']);
        $categoryId = DB::table('categories')->insertGetId(['nom' => 'Catégorie']);
        $medicineData = ['nom' => 'Médicament Test', 'prix' => 1250, 'stock' => 10, 'categorie_id' => $categoryId, 'pharmacie_id' => $pharmacyId, 'prescription_obligatoire' => true, 'created_at' => $date, 'updated_at' => $date];
        $canonicalId = DB::table('medicaments')->insertGetId($medicineData);
        $duplicateId = DB::table('medicaments')->insertGetId($medicineData);
        $orderId = DB::table('commandes')->insertGetId(['client_id' => $clientId, 'pharmacie_id' => $pharmacyId, 'montant_total' => 2500, 'statut' => 'validee', 'created_at' => $date, 'updated_at' => $date]);
        DB::table('ligne_commandes')->insert(['commande_id' => $orderId, 'medicament_id' => $duplicateId, 'quantite' => 2, 'prix_unitaire' => 1250, 'created_at' => $date, 'updated_at' => $date]);

        $this->artisan('migrate', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseHas('reservations', ['id' => $orderId, 'statut' => 'CONFIRMEE', 'total' => 2500, 'sous_total' => 2500, 'date_limite_retrait' => '2025-05-03 10:00:00']);
        $this->assertDatabaseHas('detail_reservations', ['reservation_id' => $orderId, 'medicament_id' => $canonicalId, 'nom_medicament' => 'Médicament Test', 'quantite' => 2, 'sous_total' => 2500]);
        $this->assertDatabaseCount('medicaments', 1);

        $migration = require database_path('migrations/2026_05_19_100002_drop_montant_total_from_reservations_table.php');
        $migration->down();
        $this->assertDatabaseHas('reservations', ['id' => $orderId, 'montant_total' => 2500, 'total' => 2500]);
    }
}
