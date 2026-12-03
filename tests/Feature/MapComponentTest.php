<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class MapComponentTest extends TestCase
{
    public function test_registration_map_is_optional_without_a_configured_key(): void
    {
        config(['googlemaps.api_key' => '']);
        $html = Blade::render('<x-google-maps inputId="adresse_pharmacie" />');
        $this->assertStringContainsString('Vous pouvez saisir votre adresse', $html);
        $this->assertStringNotContainsString('maps.googleapis.com', $html);
    }

    public function test_map_configuration_is_javascript_safe_and_accepts_zero_coordinates(): void
    {
        config(['googlemaps.api_key' => 'fake-public-test-key']);
        $html = Blade::render('<x-google-maps inputId="adresse_pharmacie" :lat="0" :lng="0" />');
        $this->assertStringContainsString("inputId   : 'adresse_pharmacie'", $html);
        $this->assertStringNotContainsString('&#039;adresse_pharmacie&#039;', $html);
        $this->assertStringContainsString('hasMarker : true', $html);
    }
}
