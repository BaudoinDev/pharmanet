<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleMapsService
{
    private string $apiKey;
    private string $country;
    private string $language;

    public function __construct()
    {
        $this->apiKey   = config('googlemaps.api_key') ?? '';
        $this->country  = config('googlemaps.default_country', 'ci');
        $this->language = config('googlemaps.default_language', 'fr');
    }

    /**
     * Geocode a plain-text address → [lat, lng, formatted_address] or null.
     */
    public function geocode(string $address): ?array
    {
        if ($this->apiKey === '' || blank($address)) return null;

        try {
            $response = Http::timeout(5)->get(config('googlemaps.geocoding_url'), [
                'address'  => $address,
                'language' => $this->language,
                'key'      => $this->apiKey,
            ]);

            $data = $response->json();

            if (($data['status'] ?? '') !== 'OK' || empty($data['results'])) {
                return null;
            }

            $result   = $data['results'][0];
            $location = $result['geometry']['location'];

            return [
                'lat'               => (float) $location['lat'],
                'lng'               => (float) $location['lng'],
                'formatted_address' => $result['formatted_address'],
            ];
        } catch (\Throwable $e) {
            Log::error('GoogleMapsService::geocode — ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Distance & duration between two addresses via Distance Matrix API.
     * Returns [distance, duration, meters, seconds] or null.
     */
    public function distance(string $origin, string $destination): ?array
    {
        if ($this->apiKey === '' || blank($origin) || blank($destination)) return null;

        try {
            $response = Http::timeout(5)->get(config('googlemaps.distance_matrix_url'), [
                'origins'      => $origin,
                'destinations' => $destination,
                'language'     => $this->language,
                'units'        => 'metric',
                'key'          => $this->apiKey,
            ]);

            $data = $response->json();

            if (($data['status'] ?? '') !== 'OK') return null;

            $element = $data['rows'][0]['elements'][0] ?? null;

            if (!$element || ($element['status'] ?? '') !== 'OK') return null;

            return [
                'distance' => $element['distance']['text'],
                'duration' => $element['duration']['text'],
                'meters'   => (int) $element['distance']['value'],
                'seconds'  => (int) $element['duration']['value'],
            ];
        } catch (\Throwable $e) {
            Log::error('GoogleMapsService::distance — ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Places Autocomplete suggestions for a partial input string.
     * Returns array of ['place_id', 'description'].
     */
    public function autocomplete(string $input, ?string $country = null): array
    {
        if ($this->apiKey === '' || strlen(trim($input)) < 2) return [];

        try {
            $response = Http::timeout(5)->get(config('googlemaps.places_autocomplete_url'), [
                'input'      => $input,
                'language'   => $this->language,
                'components' => 'country:' . ($country ?? $this->country),
                'key'        => $this->apiKey,
            ]);

            $data = $response->json();

            if (($data['status'] ?? '') !== 'OK') return [];

            return array_map(fn($p) => [
                'place_id'    => $p['place_id'],
                'description' => $p['description'],
            ], $data['predictions'] ?? []);
        } catch (\Throwable $e) {
            Log::error('GoogleMapsService::autocomplete — ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Reverse geocode coordinates → formatted address string or null.
     */
    public function reverseGeocode(float $lat, float $lng): ?string
    {
        if ($this->apiKey === '') return null;

        try {
            $response = Http::timeout(5)->get(config('googlemaps.geocoding_url'), [
                'latlng'   => "{$lat},{$lng}",
                'language' => $this->language,
                'key'      => $this->apiKey,
            ]);

            $data = $response->json();

            if (($data['status'] ?? '') !== 'OK' || empty($data['results'])) return null;

            return $data['results'][0]['formatted_address'];
        } catch (\Throwable $e) {
            Log::error('GoogleMapsService::reverseGeocode — ' . $e->getMessage());
            return null;
        }
    }
}
