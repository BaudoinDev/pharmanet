<?php

namespace Tests\Feature;

use App\Models\Ordonnance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesReservationFixtures;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesReservationFixtures, RefreshDatabase;

    public function test_homepage_counts_only_accepted_pharmacies(): void
    {
        $this->createPharmacy(['garde' => true]);
        $this->createPharmacy(['statut' => 'en_attente', 'garde' => true]);
        $this->createPharmacy(['statut' => 'suspendue', 'garde' => true]);

        $this->get('/')->assertOk()->assertViewHas('stats', fn ($stats) => $stats['pharmacies'] === 1 && $stats['garde'] === 1);
    }

    public function test_client_dashboard_uses_current_statuses_totals_and_prescriptions(): void
    {
        $client = $this->createClientProfile();
        $pharmacy = $this->createPharmacy();
        $pending = $this->createReservation($client, $pharmacy);
        $this->createReservation($client, $pharmacy, 'RETIREE');
        $this->createReservation($this->createClientProfile(), $pharmacy);
        Ordonnance::create(['client_id' => $client->id, 'reservation_id' => $pending->id, 'fichier_path' => 'audit.pdf', 'statut' => 'EN_ATTENTE', 'nom_medecin' => 'Médecin Test']);

        $this->actingAs($client->user)->get('/client/dashboard')->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats === ['total' => 2, 'en_attente' => 1, 'terminees' => 1, 'ordonnances' => 1])
            ->assertSee('1 250 FCFA')->assertSee('Retirée')->assertSee('Médecin Test')->assertDontSee(' DA');
    }

    public function test_pharmacy_dashboard_and_notifications_use_current_reservations(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 3));
        $client = $this->createClientProfile();
        $pharmacy = $this->createPharmacy();
        $this->createReservation($client, $pharmacy);
        $old = $this->createReservation($client, $pharmacy, 'RETIREE');
        $old->forceFill(['created_at' => now()->subYear()])->save();

        $this->actingAs($pharmacy->user)->get('/pharmacie/dashboard')->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['commandes_total'] === 2 && $stats['commandes_attente'] === 1 && $stats['commandes_mois'] === 1)
            ->assertSee('1 250')->assertSee('Retirée');
    }

    public function test_admin_monthly_totals_exclude_the_previous_year(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 3));
        $client = $this->createClientProfile();
        $pharmacy = $this->createPharmacy();
        $this->createReservation($client, $pharmacy);
        $old = $this->createReservation($client, $pharmacy);
        $old->forceFill(['created_at' => now()->subYear()])->save();

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin/dashboard')
            ->assertOk()->assertViewHas('stats', fn ($stats) => $stats['commandes_mois'] === 1);
    }

    public function test_legacy_order_urls_redirect_to_the_current_reservation_pages(): void
    {
        $client = $this->createClientProfile();
        $this->actingAs($client->user)->get('/client/commandes')->assertRedirect(route('client.reservations.index'));
        $pharmacy = $this->createPharmacy();
        $this->actingAs($pharmacy->user)->get('/pharmacie/commandes')->assertRedirect(route('pharmacie.reservations.index'));
        $this->get('/pharmacie/reservations')->assertOk();
    }
}
