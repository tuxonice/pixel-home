<?php

$list = static fn (string $value): array => array_values(array_filter(array_map('trim', explode(',', $value))));

return [

    /*
    |--------------------------------------------------------------------------
    | Access Restriction
    |--------------------------------------------------------------------------
    |
    | When enabled, only requests coming from an allowed IP address (or from a
    | country on the allowed list) can reach the application. Every other
    | request receives a 404 response.
    |
    */

    'enabled' => (bool) env('ACCESS_RESTRICTION_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Allowed IP Addresses
    |--------------------------------------------------------------------------
    |
    | Comma separated list of IPv4/IPv6 addresses or CIDR ranges that are
    | always allowed, without any country lookup.
    |
    */

    'allowed_ips' => $list((string) env('ACCESS_ALLOWED_IPS', '')),

    /*
    |--------------------------------------------------------------------------
    | Allowed Countries
    |--------------------------------------------------------------------------
    |
    | Comma separated list of ISO 3166-1 alpha-2 country codes (e.g. "PT,ES").
    |
    */

    'allowed_countries' => array_map('strtoupper', $list((string) env('ACCESS_ALLOWED_COUNTRIES', ''))),

    /*
    |--------------------------------------------------------------------------
    | Country Cache TTL
    |--------------------------------------------------------------------------
    |
    | How long (in seconds) the country resolved for an IP address is cached.
    |
    */

    'country_cache_ttl' => (int) env('ACCESS_COUNTRY_CACHE_TTL', 86400),

    /*
    |--------------------------------------------------------------------------
    | Geolocation Endpoint
    |--------------------------------------------------------------------------
    |
    | The free ip-api.com plan only supports plain HTTP and is limited to 45
    | requests per minute per server.
    |
    */

    'lookup_url' => env('ACCESS_LOOKUP_URL', 'http://ip-api.com/json'),

];
