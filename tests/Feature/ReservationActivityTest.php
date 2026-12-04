<?php

namespace Tests\Feature;

use App\Models\Medicament;
use App\Models\Reservation;
use App\Models\ReservationAlert;
use App\Models\ReservationEvent;
use App\Models\User;
use App\Services\Reservations\ReservationWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\Concerns\CreatesReservationFixtures;
use Tests\TestCase;

class ReservationActivityTest extends TestCase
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
        $this->medicine = Medicament::create(['nom' => 'PRIVATE-MEDICINE-NAME']);
        $this->pharmacy->medicaments()->attach($this->medicine, ['stock' => 20, 'prix' => 1250]);
    }

    private function payload(): array
    {
        return ['pharmacie_id' => $this->pharmacy->id, 'medicaments' => [['id' => $this->medicine->id, 'quantite' => 1]],
            'request_token' => (string) Str::uuid(), 'commentaire' => 'PRIVATE-COMMENT'];
    }

    private function checkout(): Reservation
    {
        return app(ReservationWorkflow::class)->create($this->client, $this->payload());
    }

    public function test_checkout_replay_creates_one_event_and_only_notifies_the_other_party(): void
    {
        $payload = $this->payload();
        $workflow = app(ReservationWorkflow::class);
        $reservation = $workflow->create($this->client, $payload);
        $this->assertSame($reservation->id, $workflow->create($this->client, $payload)->id);
        $this->assertDatabaseCount('reservation_events', 1);
        $this->assertDatabaseCount('reservation_alerts', 1);
        $this->assertDatabaseHas('reservation_events', ['reservation_id' => $reservation->id, 'actor_id' => $this->client->user_id, 'kind' => 'created']);
        $this->assertSame($this->pharmacy->user_id, ReservationAlert::firstOrFail()->user_id);
        $this->assertStringNotContainsString('PRIVATE', ReservationEvent::firstOrFail()->toJson());
    }

    public function test_rollback_does_not_leave_a_reservation_event_alert_or_reserved_stock(): void
    {
        try {
            DB::transaction(function () {
                $this->checkout();
                throw new RuntimeException('Simulated surrounding transaction failure');
            });
        } catch (RuntimeException) {
        }
        $this->assertDatabaseCount('reservations', 0);
        $this->assertDatabaseCount('reservation_events', 0);
        $this->assertDatabaseCount('reservation_alerts', 0);
        $this->assertSame(20, (int) DB::table('medicament_pharmacie')->value('stock'));
    }

    public function test_status_retries_do_not_duplicate_history_or_notifications(): void
    {
        $reservation = $this->checkout();
        $workflow = app(ReservationWorkflow::class);
        foreach (['CONFIRMEE', 'PRETE'] as $status) {
            $workflow->transition($reservation, $this->pharmacy->user, $status);
            $workflow->transition($reservation, $this->pharmacy->user, $status);
        }
        $workflow->complete($reservation, $this->pharmacy->user, $reservation->code_retrait, 'ESPECES');
        $workflow->complete($reservation, $this->pharmacy->user, $reservation->code_retrait, 'ESPECES');
        $this->assertSame(['created', 'confirmed', 'ready', 'collected'], $reservation->events()->orderBy('id')->pluck('kind')->all());
        $this->assertSame(3, ReservationAlert::where('user_id', $this->client->user_id)->count());
        $this->assertDatabaseCount('ventes', 1);
    }

    public function test_failed_or_unauthorized_transition_does_not_create_an_event(): void
    {
        $reservation = $this->checkout();
        $this->actingAs($this->pharmacy->user)->postJson(route('pharmacie.reservations.ready', $reservation))->assertUnprocessable();
        $other = $this->createPharmacy();
        $this->actingAs($other->user)->postJson(route('pharmacie.reservations.confirm', $reservation))->assertForbidden();
        $this->assertDatabaseCount('reservation_events', 1);
        $this->assertDatabaseCount('reservation_alerts', 1);
    }

    public function test_cancel_and_expire_are_recorded_only_once(): void
    {
        $workflow = app(ReservationWorkflow::class);
        $cancelled = $this->checkout();
        $workflow->cancel($cancelled, $this->client->user, 'PRIVATE-CANCELLATION-REASON');
        $workflow->cancel($cancelled, $this->client->user, 'Repeated');
        $expired = $this->checkout();
        $expired->update(['date_limite_retrait' => now()->subMinute()]);
        $this->assertTrue($workflow->expire($expired->id));
        $this->assertFalse($workflow->expire($expired->id));
        $this->assertSame(1, ReservationEvent::where('kind', 'cancelled')->count());
        $this->assertSame(1, ReservationEvent::where('kind', 'expired')->count());
        $this->assertSame('system', ReservationEvent::where('kind', 'expired')->firstOrFail()->actor_role);
        $this->assertStringNotContainsString('PRIVATE-CANCELLATION', ReservationEvent::all()->toJson());
    }

    public function test_inbox_is_private_and_get_does_not_mark_notifications_as_read(): void
    {
        $reservation = $this->checkout();
        $alert = ReservationAlert::firstOrFail();
        $this->actingAs($this->client->user)->get(route('client.notifications.index'))->assertOk()->assertSee('Aucune notification');
        $this->actingAs($this->pharmacy->user)->get(route('pharmacie.notifications.index'))->assertOk()->assertSee($reservation->numero_reservation)->assertSee('Non lue')->assertDontSee('PRIVATE-MEDICINE')->assertDontSee('PRIVATE-COMMENT')->assertDontSee($reservation->code_retrait);
        $this->assertNull($alert->fresh()->read_at);
        $this->actingAs($this->createPharmacy()->user)->post(route('pharmacie.notifications.open', $alert))->assertNotFound();
        $this->assertNull($alert->fresh()->read_at);
    }

    public function test_open_marks_only_the_owned_alert_and_redirects_to_the_authorized_reservation(): void
    {
        $reservation = $this->checkout();
        $alert = ReservationAlert::firstOrFail();
        app(ReservationWorkflow::class)->transition($reservation, $this->pharmacy->user, 'CONFIRMEE');
        $otherAlert = ReservationAlert::where('user_id', $this->client->user_id)->firstOrFail();
        $this->actingAs($this->pharmacy->user)->post(route('pharmacie.notifications.open', $alert))->assertRedirect(route('pharmacie.reservations.show', $reservation));
        $this->assertNotNull($alert->fresh()->read_at);
        $this->assertNull($otherAlert->fresh()->read_at);
    }

    public function test_read_all_only_affects_notifications_of_the_authenticated_user(): void
    {
        $reservation = $this->checkout();
        app(ReservationWorkflow::class)->transition($reservation, $this->pharmacy->user, 'CONFIRMEE');
        $this->actingAs($this->client->user)->post(route('client.notifications.read-all'))->assertRedirect(route('client.notifications.index'));
        $this->assertSame(0, ReservationAlert::visibleTo($this->client->user)->whereNull('read_at')->count());
        $this->assertSame(1, ReservationAlert::visibleTo($this->pharmacy->user)->whereNull('read_at')->count());
    }

    public function test_transferred_pharmacy_and_deleted_reservations_are_no_longer_visible_to_the_old_recipient(): void
    {
        $reservation = $this->checkout();
        $alert = ReservationAlert::firstOrFail();
        $oldOwner = $this->pharmacy->user;
        $newOwner = User::factory()->create(['role' => 'pharmacie']);
        $this->pharmacy->update(['user_id' => $newOwner->id]);
        $this->createPharmacy(['user_id' => $oldOwner->id]);
        $oldOwner->unsetRelation('pharmacie');
        $this->actingAs($oldOwner)->get(route('pharmacie.notifications.index'))->assertOk()->assertDontSee($reservation->numero_reservation);
        $this->post(route('pharmacie.notifications.open', $alert))->assertNotFound();
        $reservation->delete();
        $this->assertSame(0, ReservationAlert::visibleTo($oldOwner)->count());
    }

    public function test_deleted_reservations_are_not_exposed_by_the_inbox_or_open_action(): void
    {
        $reservation = $this->checkout();
        app(ReservationWorkflow::class)->transition($reservation, $this->pharmacy->user, 'CONFIRMEE');
        $alert = ReservationAlert::where('user_id', $this->client->user_id)->firstOrFail();
        $reservation->delete();
        $this->actingAs($this->client->user)->get(route('client.notifications.index'))->assertOk()->assertDontSee($reservation->numero_reservation);
        $this->post(route('client.notifications.open', $alert))->assertNotFound();
    }

    public function test_suspended_accounts_cannot_read_notifications_or_history(): void
    {
        $reservation = $this->checkout();
        $owner = $this->pharmacy->user;
        $owner->forceFill(['status' => 'suspendu'])->save();
        $this->assertSame(0, ReservationAlert::visibleTo($owner)->count());
        $this->actingAs($owner)->get(route('pharmacie.notifications.index'))->assertRedirect(route('login'));
        $this->get(route('pharmacie.reservations.show', $reservation))->assertRedirect(route('login'));
    }

    public function test_history_is_available_to_participants_but_not_other_clients(): void
    {
        $reservation = $this->checkout();
        app(ReservationWorkflow::class)->transition($reservation, $this->pharmacy->user, 'CONFIRMEE');
        $this->actingAs($this->client->user)->get(route('client.reservations.show', $reservation))->assertOk()->assertSee('Historique de la réservation')->assertSee('Réservation confirmée')->assertViewHas('events', fn ($events) => $events->total() === 2);
        $this->actingAs($this->pharmacy->user)->get(route('pharmacie.reservations.show', $reservation))->assertOk()->assertSee('Historique de la réservation');
        $this->actingAs($this->createClientProfile()->user)->get(route('client.reservations.show', $reservation))->assertForbidden();
    }

    public function test_historical_reservations_do_not_receive_invented_events(): void
    {
        $reservation = $this->createReservation($this->client, $this->pharmacy);
        $this->actingAs($this->client->user)->get(route('client.reservations.show', $reservation))->assertOk()->assertSee('Aucun événement enregistré');
        $this->assertDatabaseCount('reservation_events', 0);
    }

    public function test_inbox_and_history_are_paginated_with_stable_order_and_filters(): void
    {
        $reservation = $this->checkout();
        for ($i = 0; $i < 24; $i++) {
            $event = ReservationEvent::create(['reservation_id' => $reservation->id, 'kind' => 'confirmed', 'reservation_status' => 'CONFIRMEE', 'actor_role' => 'pharmacie', 'created_at' => now()]);
            ReservationAlert::create(['reservation_event_id' => $event->id, 'user_id' => $this->client->user_id, 'created_at' => now()]);
        }
        $this->actingAs($this->client->user)->get(route('client.notifications.index', ['filter' => 'unread']))->assertOk()->assertViewHas('notifications', fn ($items) => $items->count() === 20 && $items->total() === 24)->assertSee('filter=unread', false);
        $this->get(route('client.notifications.index', ['filter' => 'unread', 'page' => 2]))->assertOk()->assertViewHas('notifications', fn ($items) => $items->count() === 4);
        $this->get(route('client.reservations.show', [$reservation, 'history_page' => 2]))->assertOk()->assertViewHas('events', fn ($items) => $items->count() === 5);
        $this->get(route('client.notifications.index', ['filter' => 'invalid']))->assertSessionHasErrors('filter');
    }

    public function test_prescription_review_and_resubmission_are_recorded_without_medical_metadata(): void
    {
        $reservation = $this->checkout();
        $this->actingAs($this->client->user)->post(route('client.ordonnances.upload'), ['reservation_id' => $reservation->id, 'fichier' => UploadedFile::fake()->create('PRIVATE-PATIENT.pdf', 5, 'application/pdf')])->assertSessionHasNoErrors();
        $prescription = $reservation->ordonnance()->firstOrFail();
        $this->actingAs($this->pharmacy->user)->post(route('pharmacie.ordonnances.review', $prescription), ['statut' => 'REFUSEE', 'motif_refus' => 'PRIVATE-REVIEW-REASON'])->assertSessionHasNoErrors();
        $this->actingAs($this->client->user)->post(route('client.ordonnances.upload'), ['reservation_id' => $reservation->id, 'fichier' => UploadedFile::fake()->create('PRIVATE-PATIENT-2.pdf', 5, 'application/pdf')])->assertSessionHasNoErrors();
        $this->assertSame(['created', 'prescription_submitted', 'prescription_rejected', 'prescription_submitted'], $reservation->events()->orderBy('id')->pluck('kind')->all());
        $this->assertStringNotContainsString('PRIVATE', ReservationEvent::all()->toJson());
    }
}
