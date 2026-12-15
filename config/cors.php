<?php

// CORS for the web client (ryada-frontend). See docs/adr/005-api-conventions.md.
//
// CORS_ALLOWED_ORIGINS is a comma separated list of origins such as
// "http://localhost:5173,https://app.example.com". It is empty by default, so no browser
// origin is allowed until it is configured. The single value "*" allows every origin.
$origins = array_values(array_filter(array_map(
    static fn (string $origin): string => rtrim(trim($origin), '/'),
    explode(',', (string) env('CORS_ALLOWED_ORIGINS', '')),
)));

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $origins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    // Without this a browser hides Retry-After (429 responses) from the JavaScript client.
    'exposed_headers' => ['Retry-After', 'Content-Language'],

    // Browsers may cache the preflight answer for 10 minutes.
    'max_age' => 600,

    // The API uses bearer tokens, not cookies.
    'supports_credentials' => false,

];
