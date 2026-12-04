<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesReservationFixtures;
use Tests\TestCase;

class PublicPageTest extends TestCase
{
    use CreatesReservationFixtures, RefreshDatabase;

    public function test_search_page_accepts_an_escaped_query_without_replacing_the_json_search_endpoint(): void
    {
        $query = '<img src=x onerror=alert(1)>';
        $this->get(route('medicaments.search', ['q' => $query]))->assertOk()
            ->assertViewHas('searchPage', true)->assertViewHas('initialQuery', $query)
            ->assertSee(e($query), false)->assertDontSee($query, false);
        $this->getJson(route('recherche', ['q' => 'medicine']))->assertOk()->assertJsonPath('results', []);
    }

    public function test_search_page_rejects_invalid_query_types_and_excessive_lengths(): void
    {
        $this->getJson(route('medicaments.search', ['q' => ['invalid']]))->assertUnprocessable();
        $this->getJson(route('medicaments.search', ['q' => str_repeat('a', 101)]))->assertUnprocessable();
    }

    public function test_public_network_counts_exclude_suspended_owners(): void
    {
        $this->createPharmacy(['garde' => true]);
        $suspended = $this->createPharmacy(['garde' => true]);
        $suspended->user->forceFill(['status' => 'suspendu'])->save();
        $this->get(route('home'))->assertOk()->assertViewHas('stats', fn ($stats) => $stats['pharmacies'] === 1 && $stats['garde'] === 1);
    }
}
