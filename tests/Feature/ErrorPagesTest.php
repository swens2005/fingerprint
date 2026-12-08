<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;

// The error pages in the lab look (story 25).

test('a page that does not exist gets the lab look, signed in or not', function () {
    $guest = $this->get('/no-such-page');
    $owner = $this->actingAs(User::factory()->create())->get('/no-such-page');

    foreach ([$guest, $owner] as $response) {
        $response->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Cold case')
            ->assertSee('Back to the overview')
            ->assertSee('class="dark"', false)
            ->assertSee('<main', false);
    }
});

test('a server error says so without saying why', function () {
    config(['app.debug' => false]);
    Route::get('/broken-on-purpose', fn () => throw new RuntimeException('a secret detail'));

    $this->get('/broken-on-purpose')
        ->assertStatus(500)
        ->assertSee('Something went wrong')
        ->assertDontSee('a secret detail');
});

test('every error page has one heading, a way back and nothing inline', function (int $code) {
    $html = View::make("errors.{$code}")->render();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain("Error {$code}")
        ->and($html)->toContain('href="'.url('/').'"')
        // The content security policy refuses inline styles and scripts.
        ->and($html)->not->toContain('<script')
        ->and($html)->not->toContain('<style')
        ->and($html)->not->toContain('style=');
})->with([403, 404, 419, 429, 500, 503]);
