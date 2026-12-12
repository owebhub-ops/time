<?php
declare(strict_types=1);

/**
 * OWH Time domain config.
 * Business hours are inclusive start, exclusive end (09:00–18:00 local).
 */
return [
    'defaults' => [
        // Slugs shown on the home world clock when localStorage is empty.
        'home_cities' => ['tokyo', 'london', 'new-york', 'delhi', 'sydney'],
        'plan_cities' => ['new-york', 'london', 'delhi', 'tokyo'],
        'convert_from' => 'Asia/Kolkata',
        'convert_to'   => ['America/Los_Angeles', 'Europe/London', 'Asia/Tokyo'],
    ],
    'business' => [
        'start' => 9,
        'end'   => 18,
    ],
    'cache' => [
        'cities_ttl'    => 3600,
        'timezones_ttl' => 3600,
        'file'          => 'storage/cache',
    ],
    'rate_limit' => [
        'api_per_minute' => 60,
        'login_per_15min' => 5,
    ],
    // Popular conversions shown on every city page (by city slug).
    'popular_targets' => ['new-york', 'london', 'delhi', 'los-angeles', 'sydney'],
];
