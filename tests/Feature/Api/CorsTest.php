<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['cors.allowed_origins' => ['http://localhost:5173']]);
});

it('answers the preflight request of an allowed origin', function () {
    /** @var TestCase $this */
    $this->options('/api/v1/auth/me', [], [
        'Origin' => 'http://localhost:5173',
        'Access-Control-Request-Method' => 'GET',
        'Access-Control-Request-Headers' => 'authorization, accept-language',
    ])
        ->assertNoContent()
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
});

it('adds the CORS headers to an error response and exposes Retry-After', function () {
    /** @var TestCase $this */
    $response = $this->getJson('/api/v1/auth/me', ['Origin' => 'http://localhost:5173'])
        ->assertUnauthorized()
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');

    expect(strtolower((string) $response->headers->get('Access-Control-Expose-Headers')))
        ->toContain('retry-after');
});

it('does not allow an origin that is not configured', function () {
    /** @var TestCase $this */
    config(['cors.allowed_origins' => ['http://localhost:5173', 'http://127.0.0.1:5173']]);

    $this->getJson('/api/v1/auth/me', ['Origin' => 'http://127.0.0.1:5173'])
        ->assertUnauthorized()
        ->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:5173');

    $this->getJson('/api/v1/auth/me', ['Origin' => 'https://evil.example'])
        ->assertUnauthorized()
        ->assertHeaderMissing('Access-Control-Allow-Origin');
});
