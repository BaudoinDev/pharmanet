<?php

namespace Tests\Feature;

use App\Models\Medicament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesReservationFixtures;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use CreatesReservationFixtures, RefreshDatabase;

    public function test_search_rejects_arrays_and_excessive_queries_and_handles_short_terms(): void
    {
        $this->getJson(route('recherche', ['q' => ['unexpected']]))->assertUnprocessable();
        $this->getJson(route('recherche', ['q' => str_repeat('a', 101)]))->assertUnprocessable();
        $this->getJson(route('recherche', ['q' => 'a']))->assertOk()->assertJsonPath('results', []);
        $this->getJson(route('recherche'))->assertOk()->assertJsonPath('count', 0);
    }

    public function test_search_only_exposes_accepted_pharmacies_with_active_accounts(): void
    {
        $medicine = Medicament::create(['nom' => 'Paracetamol']);
        foreach (['en_attente', 'refusee', 'suspendue', 'acceptee'] as $status) {
            $pharmacy = $this->createPharmacy(['statut' => $status]);
            $pharmacy->medicaments()->attach($medicine, ['stock' => 5, 'prix' => 1000]);
        }
        $suspendedOwner = $this->createPharmacy();
        $suspendedOwner->user->forceFill(['status' => 'suspendu'])->save();
        $suspendedOwner->medicaments()->attach($medicine, ['stock' => 5, 'prix' => 500]);
        $this->getJson(route('recherche', ['q' => 'Paracetamol']))->assertOk()->assertJsonCount(1, 'results')->assertJsonPath('results.0.prix', 1000);
    }

    public function test_search_sorts_available_stock_before_price_and_returns_useful_public_fields(): void
    {
        $medicine = Medicament::create(['nom' => 'Paracetamol', 'prescription_obligatoire' => true]);
        foreach ([[0, 100], [5, 1500], [2, 1000]] as [$stock, $price]) {
            $pharmacy = $this->createPharmacy(['latitude' => 0, 'longitude' => 0]);
            $pharmacy->medicaments()->attach($medicine, ['stock' => $stock, 'prix' => $price]);
        }
        $this->getJson(route('recherche', ['q' => 'Paracetamol']))->assertOk()
            ->assertJsonPath('results.0.prix', 1000)->assertJsonPath('results.0.disponible', true)
            ->assertJsonPath('results.0.prescription', true)->assertJsonPath('results.0.lat', 0)
            ->assertJsonPath('results.1.prix', 1500)->assertJsonPath('results.2.disponible', false)
            ->assertJsonMissingPath('results.0.password')->assertJsonMissingPath('results.0.email');
    }

    public function test_results_are_bounded_and_truncation_is_explicit(): void
    {
        $pharmacy = $this->createPharmacy();
        for ($i = 0; $i < 41; $i++) {
            $medicine = Medicament::create(['nom' => 'Bounded medicine '.$i]);
            $pharmacy->medicaments()->attach($medicine, ['stock' => 5, 'prix' => 1000 + $i]);
        }
        $this->getJson(route('recherche', ['q' => 'Bounded medicine']))->assertOk()->assertJsonCount(40, 'results')->assertJsonPath('count', 40)->assertJsonPath('truncated', true)->assertJsonPath('results.39.prix', 1039);
    }

    public function test_percent_and_underscore_are_literal_search_characters(): void
    {
        $pharmacy = $this->createPharmacy();
        foreach (['Ordinary medicine', 'Medicine %_ special'] as $name) {
            $medicine = Medicament::create(['nom' => $name]);
            $pharmacy->medicaments()->attach($medicine, ['stock' => 5, 'prix' => 1250]);
        }
        $this->getJson(route('recherche', ['q' => '%_']))->assertOk()->assertJsonCount(1, 'results')->assertJsonPath('results.0.medicament_nom', 'Medicine %_ special');
    }
}
