<?php

use App\Models\User;

function runAsProduction(): void
{
    app()->detectEnvironment(fn () => 'production');
}

test('a production copy that is not the demo answers nothing', function (string $uri) {
    runAsProduction();
    config(['fingerprint.demo' => false]);

    $this->actingAs(User::factory()->create())->get($uri)->assertStatus(503);
})->with(['/', '/login', '/settings/security', '/up']);

test('the demo may run as production', function () {
    runAsProduction();
    config(['fingerprint.demo' => true]);

    $this->get('/login')->assertOk();
});

test('a local copy runs without demo mode', function () {
    config(['fingerprint.demo' => false]);

    $this->get('/login')->assertOk();
});
