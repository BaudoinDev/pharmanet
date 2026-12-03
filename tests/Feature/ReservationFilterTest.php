<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesReservationFixtures;
use Tests\TestCase;

class ReservationFilterTest extends TestCase
{
    use CreatesReservationFixtures, RefreshDatabase;

    public function test_client_status_filter_searches_the_whole_history_and_preserves_pagination(): void
    {
        $client = $this->createClientProfile();
        $pharmacy = $this->createPharmacy(['nom' => 'Matching Pharmacy']);
        for ($i = 0; $i < 12; $i++) {
            $this->createReservation($client, $pharmacy, 'PRETE');
        }
        $this->createReservation($client, $pharmacy, 'ANNULEE');
        $this->createReservation($this->createClientProfile(), $pharmacy, 'PRETE');
        $response = $this->actingAs($client->user)->get(route('client.reservations.index', ['statut' => 'PRETE', 'search' => 'Matching']));
        $response->assertOk()->assertViewHas('reservations', fn ($rows) => $rows->total() === 12 && $rows->count() === 10 && $rows->getCollection()->every(fn ($row) => $row->client_id === $client->id && $row->statut === 'PRETE'));
        $response->assertSee('statut=PRETE', false)->assertSee('search=Matching', false);
        $this->get(route('client.reservations.index', ['statut' => 'EXPIREE']))->assertOk()->assertViewHas('reservations', fn ($rows) => $rows->total() === 0);
    }

    public function test_pharmacy_filter_keeps_search_and_status_on_later_pages(): void
    {
        $client = $this->createClientProfile();
        $pharmacy = $this->createPharmacy();
        for ($i = 0; $i < 21; $i++) {
            $this->createReservation($client, $pharmacy, 'EXPIREE');
        }
        $this->createReservation($client, $this->createPharmacy(), 'EXPIREE');
        $this->actingAs($pharmacy->user)->get(route('pharmacie.reservations.index', ['statut' => 'EXPIREE', 'search' => 'RES-TEST']))->assertOk()
            ->assertViewHas('reservations', fn ($rows) => $rows->total() === 21 && $rows->count() === 20)
            ->assertSee('statut=EXPIREE', false)->assertSee('search=RES-TEST', false);
    }

    public function test_invalid_statuses_and_array_searches_are_rejected_for_both_roles(): void
    {
        foreach (['client' => $this->createClientProfile()->user, 'pharmacie' => $this->createPharmacy()->user] as $role => $user) {
            $this->actingAs($user)->getJson(route($role.'.reservations.index', ['statut' => 'unknown']))->assertUnprocessable();
            $this->getJson(route($role.'.reservations.index', ['search' => ['unexpected']]))->assertUnprocessable();
        }
    }
}
