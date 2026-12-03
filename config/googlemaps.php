<?php

return [
    'api_key'              => env('GOOGLE_MAPS_API_KEY'),
    'geocoding_url'        => 'https://maps.googleapis.com/maps/api/geocode/json',
    'distance_matrix_url'  => 'https://maps.googleapis.com/maps/api/distancematrix/json',
    'places_autocomplete_url' => 'https://maps.googleapis.com/maps/api/place/autocomplete/json',
    'default_country'      => env('GOOGLE_MAPS_DEFAULT_COUNTRY', 'ci'),
    'default_language'     => env('GOOGLE_MAPS_DEFAULT_LANGUAGE', 'fr'),
    'default_lat'          => env('GOOGLE_MAPS_DEFAULT_LAT', 5.3599517),
    'default_lng'          => env('GOOGLE_MAPS_DEFAULT_LNG', -4.0082563),
];
