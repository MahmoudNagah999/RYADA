<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

it('hides the Horizon dashboard from guests', function () {
    $this->get('/horizon')->assertForbidden();
});

it('hides the Horizon dashboard from a club user session', function () {
    $this->actingAs(User::factory()->create())->get('/horizon')->assertForbidden();
});

it('opens the Horizon gate only for an admin session', function () {
    expect(Gate::allows('viewHorizon'))->toBeFalse();

    $this->actingAs(Admin::factory()->create(), 'admin');

    expect(Gate::allows('viewHorizon'))->toBeTrue();
});

dataset('environments', [
    'local' => ['local'],
    'testing' => ['testing'],
    'production' => ['production'],
]);

it('rejects an anonymous visitor in every environment', function (string $environment) {
    app()->detectEnvironment(fn (): string => $environment);

    $this->get('/horizon')->assertForbidden();
})->with('environments');

it('rejects a club user session in every environment', function (string $environment) {
    app()->detectEnvironment(fn (): string => $environment);

    $this->actingAs(User::factory()->create())->get('/horizon')->assertForbidden();
})->with('environments');

it('rejects a club Sanctum token in every environment', function (string $environment) {
    app()->detectEnvironment(fn (): string => $environment);

    $token = User::factory()->create()->createToken('horizon-access')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$token}")
        ->get('/horizon')
        ->assertForbidden();
})->with('environments');

it('opens the Horizon dashboard for a super-admin in every environment', function (string $environment) {
    app()->detectEnvironment(fn (): string => $environment);

    $this->actingAs(Admin::factory()->create(), 'admin')
        ->get('/horizon')
        ->assertOk();
})->with('environments');
