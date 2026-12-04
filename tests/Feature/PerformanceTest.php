<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Medicament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesReservationFixtures;
use Tests\TestCase;

class PerformanceTest extends TestCase
{
    use CreatesReservationFixtures, RefreshDatabase;

    public function test_admin_pharmacy_search_and_filters_cover_all_pages_with_global_counts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        for ($i = 0; $i < 24; $i++) {
            $this->createPharmacy(['nom' => 'Matched pharmacy '.$i]);
        }
        for ($i = 0; $i < 7; $i++) {
            $this->createPharmacy(['statut' => 'en_attente']);
        }
        $this->createPharmacy(['statut' => 'suspendue']);
        $this->actingAs($admin)->get(route('admin.pharmacies', ['search' => 'Matched', 'statut' => 'acceptee']))->assertOk()
            ->assertViewHas('pharmacies', fn ($rows) => $rows->count() === 20 && $rows->total() === 24)
            ->assertViewHas('counts', fn ($counts) => (int) $counts['toutes'] === 32 && (int) $counts['en_attente'] === 7)
            ->assertSee('search=Matched', false)->assertSee('statut=acceptee', false);
        $this->get(route('admin.pharmacies', ['page' => 2, 'search' => 'Matched', 'statut' => 'acceptee']))->assertOk()->assertViewHas('pharmacies', fn ($rows) => $rows->count() === 4);
    }

    public function test_client_totals_are_not_limited_to_the_visible_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        for ($i = 0; $i < 23; $i++) {
            $client = $this->createClientProfile();
            $client->forceFill(['sexe' => $i % 2 === 0 ? 'homme' : 'femme', 'created_at' => $i < 5 ? now()->subDays(60) : now()])->save();
        }
        $this->actingAs($admin)->get(route('admin.clients'))->assertOk()->assertViewHas('clients', fn ($rows) => $rows->count() === 20 && $rows->total() === 23)
            ->assertViewHas('summary', fn ($summary) => (int) $summary->total === 23 && (int) $summary->hommes === 12 && (int) $summary->femmes === 11 && (int) $summary->recent === 18);
    }

    public function test_dashboard_pending_preview_and_admin_lists_are_bounded(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        for ($i = 0; $i < 23; $i++) {
            $this->createPharmacy(['statut' => 'en_attente']);
            User::factory()->create(['role' => 'admin']);
        }
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertViewHas('demandesEnAttente', fn ($rows) => $rows->count() === 8)->assertViewHas('stats', fn ($stats) => (int) $stats['pharmacies_attente'] === 23);
        $this->get(route('admin.demandes.pharmacies'))->assertOk()->assertViewHas('demandes', fn ($rows) => $rows->count() === 20 && $rows->total() === 23);
        $this->get(route('admin.administrateurs'))->assertOk()->assertViewHas('admins', fn ($rows) => $rows->count() === 20 && $rows->total() === 24);
    }

    public function test_admin_list_filters_reject_arrays_and_invalid_statuses(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->getJson(route('admin.pharmacies', ['statut' => 'unknown']))->assertUnprocessable();
        foreach (['admin.pharmacies', 'admin.clients'] as $route) {
            $this->getJson(route($route, ['search' => ['unexpected']]))->assertUnprocessable();
        }
    }

    public function test_category_query_count_does_not_grow_with_the_number_of_rows(): void
    {
        $pharmacy = $this->createPharmacy();
        for ($i = 0; $i < 5; $i++) {
            Categorie::create(['nom' => 'Category '.$i, 'created_by_pharmacie_id' => $pharmacy->id]);
        }
        $this->actingAs($pharmacy->user)->get(route('pharmacie.categories'))->assertOk();
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->get(route('pharmacie.categories'))->assertOk();
        $small = count(DB::getQueryLog());
        for ($i = 5; $i < 40; $i++) {
            Categorie::create(['nom' => 'Category '.$i, 'created_by_pharmacie_id' => $pharmacy->id]);
        }
        DB::flushQueryLog();
        $this->get(route('pharmacie.categories'))->assertOk()->assertViewHas('categories', fn ($rows) => $rows->count() === 20 && $rows->total() === 40);
        $large = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertLessThanOrEqual($small + 2, $large, 'Category listing must not query the database once per displayed category.');
    }

    public function test_batch_category_controls_agree_with_the_mutation_policy(): void
    {
        $pharmacy = $this->createPharmacy();
        $other = $this->createPharmacy();
        $own = Categorie::create(['nom' => 'Own', 'created_by_pharmacie_id' => $pharmacy->id]);
        $shared = Categorie::create(['nom' => 'Shared', 'created_by_pharmacie_id' => $pharmacy->id]);
        Categorie::create(['nom' => 'Other', 'created_by_pharmacie_id' => $other->id]);
        Categorie::create(['nom' => 'Legacy']);
        $medicine = Medicament::create(['nom' => 'Shared medicine', 'categorie_id' => $shared->id]);
        foreach ([$pharmacy, $other] as $row) {
            $row->medicaments()->attach($medicine, ['stock' => 5, 'prix' => 1000]);
        }
        $response = $this->actingAs($pharmacy->user)->get(route('pharmacie.categories'))->assertOk();
        foreach ($response->viewData('categories') as $category) {
            $this->assertSame(Gate::forUser($pharmacy->user)->allows('update', $category), $category->can_manage);
        }
        $this->assertTrue($response->viewData('categories')->firstWhere('id', $own->id)->can_manage);
        $response->assertViewHas('categoryStats', fn ($stats) => $stats === ['total' => 4, 'used' => 1, 'unused' => 3, 'medicines' => 1]);
    }

    public function test_reservation_scope_and_order_indexes_are_available(): void
    {
        $names = array_column(Schema::getIndexes('reservations'), 'name');
        foreach (['client', 'pharmacy'] as $role) {
            $this->assertContains('reservations_'.$role.'_recent_idx', $names);
            $this->assertContains('reservations_'.$role.'_status_recent_idx', $names);
        }
    }
}
