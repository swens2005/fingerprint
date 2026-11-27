<?php

use App\Models\User;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;

/** GET routes a guest may open: the login screens and the health check. */
const PUBLIC_GET_ROUTES = ['login', 'two-factor.login'];

test('a guest is sent to login from every other page', function () {
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RoutingRoute $route) => in_array('GET', $route->methods(), true))
        ->reject(fn (RoutingRoute $route) => in_array($route->getName(), PUBLIC_GET_ROUTES, true))
        ->reject(fn (RoutingRoute $route) => $route->uri() === 'up')
        ->reject(fn (RoutingRoute $route) => str_starts_with($route->uri(), '_'));

    expect($routes)->not->toBeEmpty();

    foreach ($routes as $route) {
        // Fill any route parameter with a dummy value; the login check
        // comes before anything looks it up.
        $uri = preg_replace('/\{[^}]+\}/', '1', $route->uri());

        $this->get('/'.ltrim((string) $uri, '/'))
            ->assertRedirect(route('login'));
    }
});

test('the home page is the overview', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('overview'));
});

test('registration, password reset and profile changes do not exist', function (string $method, string $uri) {
    $this->actingAs(User::factory()->create())
        ->call($method, $uri)
        ->assertNotFound();
})->with([
    'register page' => ['GET', '/register'],
    'register' => ['POST', '/register'],
    'forgot password page' => ['GET', '/forgot-password'],
    'send reset link' => ['POST', '/forgot-password'],
    'reset password page' => ['GET', '/reset-password/token'],
    'reset password' => ['POST', '/reset-password'],
    'change password' => ['PUT', '/settings/password'],
    'profile page' => ['GET', '/settings/profile'],
    'update profile' => ['PATCH', '/settings/profile'],
    'delete account' => ['DELETE', '/settings/profile'],
    'appearance' => ['GET', '/settings/appearance'],
    'dashboard' => ['GET', '/dashboard'],
]);

test('guest-only screens are closed to guests too when they do not exist', function () {
    $this->get('/register')->assertNotFound();
    $this->get('/forgot-password')->assertNotFound();
});
