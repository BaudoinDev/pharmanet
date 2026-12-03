<?php

namespace Tests\Feature\Security;

use App\Models\Categorie;
use App\Models\DetailReservation;
use App\Models\Medicament;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesReservationFixtures;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use CreatesReservationFixtures, RefreshDatabase;

    public function test_other_clients_cannot_read_cancel_or_pay_a_reservation(): void
    {
        $owner = $this->createClientProfile();
        $reservation = $this->createReservation($owner, $this->createPharmacy(), 'PRETE');
        $this->actingAs($this->createClientProfile()->user)->get(route('client.reservations.show', $reservation))->assertForbidden();
        foreach (['cancel', 'payer', 'payment.prepare'] as $action) {
            $this->postJson(route('client.reservations.'.$action, $reservation), ['transaction_id' => 'not-used'])->assertForbidden();
        }
        Http::assertNothingSent();
    }

    public function test_other_pharmacies_cannot_read_or_mutate_a_reservation(): void
    {
        $reservation = $this->createReservation($this->createClientProfile(), $this->createPharmacy());
        $this->actingAs($this->createPharmacy()->user)->get(route('pharmacie.reservations.show', $reservation))->assertForbidden();
        foreach (['confirm', 'ready', 'complete'] as $action) {
            $this->postJson(route('pharmacie.reservations.'.$action, $reservation))->assertForbidden();
        }
    }

    public function test_suspended_pharmacy_sessions_cannot_mutate_any_business_route(): void
    {
        $pharmacy = $this->createPharmacy();
        $reservation = $this->createReservation($this->createClientProfile(), $pharmacy);
        $pharmacy->update(['statut' => 'suspendue']);
        $this->actingAs($pharmacy->user)->postJson(route('pharmacie.reservations.confirm', $reservation))->assertForbidden();
        $this->postJson(route('pharmacie.categories.store'), ['nom' => 'Forbidden'])->assertForbidden();
        $this->postJson(route('pharmacie.medicaments.importer'))->assertForbidden();
        $this->get(route('pharmacie.reservations.index'))->assertRedirect(route('pharmacie.en-attente'));
        $this->assertDatabaseCount('categories', 0);
        $this->assertSame('EN_ATTENTE', $reservation->fresh()->statut);
    }

    public function test_account_suspension_invalidates_an_existing_session(): void
    {
        $client = $this->createClientProfile();
        $this->actingAs($client->user);
        $client->user->forceFill(['status' => 'suspendu'])->save();
        $this->getJson('/client/dashboard')->assertForbidden();
        $this->assertGuest();
    }

    public function test_suspended_users_cannot_login_through_either_login_form(): void
    {
        $client = $this->createClientProfile();
        $client->user->forceFill(['status' => 'suspendu'])->save();
        foreach (['/login', '/client/connexion'] as $path) {
            $this->post($path, ['email' => $client->email, 'password' => 'password'])->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_client_login_cannot_bypass_the_shared_rate_limiter(): void
    {
        Event::fake([Lockout::class]);
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->post('/client/connexion', ['email' => 'unknown@example.test', 'password' => 'incorrect'])->assertSessionHasErrors('email');
        }
        Event::assertDispatched(Lockout::class);
    }

    public function test_only_another_active_administrator_can_change_account_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = $this->createClientProfile();
        $this->actingAs($admin)->patch(route('admin.utilisateurs.status', $target->user), ['status' => 'suspendu'])->assertRedirect();
        $this->assertSame('suspendu', $target->user->fresh()->status);
        $this->patchJson(route('admin.utilisateurs.status', $admin), ['status' => 'suspendu'])->assertForbidden();
    }

    public function test_shared_drug_definition_is_protected_but_local_stock_and_price_remain_editable(): void
    {
        $first = $this->createPharmacy();
        $second = $this->createPharmacy();
        $medicine = Medicament::create(['nom' => 'Shared medicine', 'prescription_obligatoire' => true]);
        $first->medicaments()->attach($medicine, ['stock' => 5, 'prix' => 1000]);
        $second->medicaments()->attach($medicine, ['stock' => 8, 'prix' => 1200]);
        $url = route('pharmacie.medicaments.update', $medicine);
        $this->actingAs($first->user)->putJson($url, ['nom' => $medicine->nom, 'prescription_obligatoire' => false, 'stock' => 6, 'prix' => 1100])->assertForbidden();
        $this->assertTrue($medicine->fresh()->prescription_obligatoire);
        $this->put($url, ['nom' => $medicine->nom, 'prescription_obligatoire' => true, 'stock' => 6, 'prix' => 1100])->assertRedirect();
        $this->assertSame(6, $first->medicaments()->first()->pivot->stock);
        $this->assertSame(8, $second->medicaments()->first()->pivot->stock);
    }

    public function test_global_and_other_pharmacy_categories_cannot_be_changed(): void
    {
        $first = $this->createPharmacy();
        $second = $this->createPharmacy();
        $global = Categorie::create(['nom' => 'Global']);
        $other = Categorie::create(['nom' => 'Other', 'created_by_pharmacie_id' => $second->id]);
        $this->actingAs($first->user);
        foreach ([$global, $other] as $category) {
            $this->putJson(route('pharmacie.categories.update', $category), ['nom' => 'Changed'])->assertForbidden();
            $this->deleteJson(route('pharmacie.categories.destroy', $category))->assertForbidden();
        }
        $this->post(route('pharmacie.categories.store'), ['nom' => 'Mine'])->assertRedirect();
        $this->assertDatabaseHas('categories', ['nom' => 'Mine', 'created_by_pharmacie_id' => $first->id]);
    }

    public function test_removing_local_stock_preserves_other_pharmacy_history(): void
    {
        $pharmacy = $this->createPharmacy();
        $other = $this->createPharmacy();
        $medicine = Medicament::create(['nom' => 'Historical medicine']);
        $pharmacy->medicaments()->attach($medicine, ['stock' => 5, 'prix' => 1000]);
        $reservation = $this->createReservation($this->createClientProfile(), $other, 'RETIREE');
        DetailReservation::create(['reservation_id' => $reservation->id, 'medicament_id' => $medicine->id, 'nom_medicament' => $medicine->nom, 'quantite' => 1, 'prix_unitaire' => 1000, 'sous_total' => 1000, 'necessite_ordonnance' => false]);
        $this->actingAs($pharmacy->user)->delete(route('pharmacie.medicaments.destroy', $medicine))->assertRedirect();
        $this->assertDatabaseHas('medicaments', ['id' => $medicine->id]);
        $this->assertSame(1, $reservation->details()->count());
        $this->assertSame(0, $pharmacy->medicaments()->count());
    }
}
