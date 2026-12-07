<?php

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/*
 * Trusted proxies (issue #36).
 *
 * bootstrap/app.php reads TRUSTED_PROXIES when the HTTP kernel is resolved. In Docker
 * (and on any server) that value is a real environment variable; in these tests
 * $_SERVER stands in for it and the application is booted again, so bootstrap/app.php
 * reads the new value exactly like a fresh container would.
 */

function registerTrustedProxiesProbe(): void
{
    // Returns exactly what Laravel sees for the current request.
    Route::get('/__trusted-proxies-probe', fn (Request $request) => response()->json([
        'ip' => $request->ip(),
        'secure' => $request->secure(),
        'host' => $request->getHost(),
    ]));
}

function trustedProxiesProbe(TestCase $test): TestResponse
{
    return $test
        ->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->withHeaders([
            'X-Forwarded-For' => '203.0.113.9',
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'api.example.test',
        ])
        ->getJson('/__trusted-proxies-probe');
}

function bootWithTrustedProxies(string $value): void
{
    $_SERVER['TRUSTED_PROXIES'] = $value;

    // The static state lives on the middleware: clear it so the next boot configures
    // the list from scratch, like a new process would.
    TrustProxies::flushState();
}

afterEach(function () {
    unset($_SERVER['TRUSTED_PROXIES'], $_ENV['TRUSTED_PROXIES']);

    TrustProxies::flushState();
});

it('trusts no proxy by default, so a forged X-Forwarded-For header cannot change the IP', function () {
    registerTrustedProxiesProbe();

    trustedProxiesProbe($this)
        ->assertOk()
        ->assertJsonPath('ip', '10.0.0.1')
        ->assertJsonPath('secure', false)
        ->assertJsonPath('host', 'localhost');
});

it('uses the forwarded client IP when the sender is a trusted proxy', function () {
    bootWithTrustedProxies('10.0.0.1');
    $this->refreshApplication();
    registerTrustedProxiesProbe();

    trustedProxiesProbe($this)
        ->assertOk()
        ->assertJsonPath('ip', '203.0.113.9')
        ->assertJsonPath('secure', true)
        ->assertJsonPath('host', 'api.example.test');
});

it('ignores the forwarded header when the trusted list contains other addresses', function () {
    bootWithTrustedProxies('10.0.0.2, 10.0.0.3');
    $this->refreshApplication();
    registerTrustedProxiesProbe();

    trustedProxiesProbe($this)
        ->assertOk()
        ->assertJsonPath('ip', '10.0.0.1')
        ->assertJsonPath('secure', false)
        ->assertJsonPath('host', 'localhost');
});

it('trusts every proxy when the list is *', function () {
    bootWithTrustedProxies('*');
    $this->refreshApplication();
    registerTrustedProxiesProbe();

    trustedProxiesProbe($this)
        ->assertOk()
        ->assertJsonPath('ip', '203.0.113.9');
});

it('parses the list: trims spaces, ignores empty items and accepts a single value', function () {
    // Spaces around entries and empty items between commas do not break the list.
    bootWithTrustedProxies('  10.0.0.1 ,,  10.0.0.2 , ');
    $this->refreshApplication();
    registerTrustedProxiesProbe();

    trustedProxiesProbe($this)
        ->assertOk()
        ->assertJsonPath('ip', '203.0.113.9');

    // A single value works too.
    bootWithTrustedProxies('10.0.0.1');
    $this->refreshApplication();
    registerTrustedProxiesProbe();

    trustedProxiesProbe($this)
        ->assertOk()
        ->assertJsonPath('ip', '203.0.113.9');

    // An empty value means "trust nobody", the safe default.
    bootWithTrustedProxies('');
    $this->refreshApplication();
    registerTrustedProxiesProbe();

    trustedProxiesProbe($this)
        ->assertOk()
        ->assertJsonPath('ip', '10.0.0.1');
});

it('keys the auth limiter on the real IP, so spoofed headers cannot evade it', function () {
    $limiter = RateLimiter::limiter('auth');

    $attempt = fn (string $forwardedFor) => $limiter(Request::create(
        '/api/v1/auth/login',
        'POST',
        ['email' => 'nobody@example.com', 'password' => 'wrong-password'],
        server: [
            'REMOTE_ADDR' => '10.0.0.1',
            'HTTP_X_FORWARDED_FOR' => $forwardedFor,
        ],
    ));

    $first = $attempt('203.0.113.9');
    $second = $attempt('198.51.100.7');

    // Two limits: per email + IP and per IP. Both must key on REMOTE_ADDR, because no
    // proxy is trusted by default, so two different headers share one bucket.
    expect($first[0]->key)->toBe($second[0]->key)
        ->and($first[0]->key)->toContain('10.0.0.1')
        ->and($first[1]->key)->toBe($second[1]->key)
        ->and($first[1]->key)->toContain('10.0.0.1');
});
