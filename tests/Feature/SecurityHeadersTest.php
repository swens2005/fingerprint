<?php

use App\Models\User;
use Illuminate\Testing\TestResponse;

function cspOf(TestResponse $response): string
{
    return (string) $response->headers->get('Content-Security-Policy');
}

test('HTML pages get a strict CSP with a nonce', function () {
    $csp = cspOf($this->get(route('login')));

    expect($csp)
        ->toContain("default-src 'self'")
        ->toMatch("/script-src 'self' 'nonce-[A-Za-z0-9]+'(;|$)/")
        ->toContain("object-src 'none'")
        ->toContain("base-uri 'self'")
        ->toContain("form-action 'self'")
        ->toContain("frame-ancestors 'none'")
        ->not->toContain('unsafe-inline')
        ->not->toContain('unsafe-eval');
});

test('the nonce in the header is the one on the page\'s script tags', function () {
    $this->withVite();

    $response = $this->get(route('login'));

    preg_match("/'nonce-([A-Za-z0-9]+)'/", cspOf($response), $match);

    expect($match[1] ?? null)->not->toBeNull();
    $response->assertSee('nonce="'.$match[1].'"', false);
})->skip(fn () => ! is_file(public_path('build/manifest.json')), 'Needs a production build (CI builds first).');

test('the page also carries the policy in a meta tag, without frame-ancestors', function () {
    $response = $this->get(route('login'));

    preg_match('/<meta http-equiv="Content-Security-Policy" content="([^"]+)">/', $response->getContent(), $meta);
    $metaPolicy = html_entity_decode($meta[1] ?? '', ENT_QUOTES);

    preg_match("/'nonce-([A-Za-z0-9]+)'/", cspOf($response), $headerNonce);

    expect($metaPolicy)
        ->toContain("default-src 'self'")
        ->toContain("'nonce-{$headerNonce[1]}'")
        ->not->toContain('frame-ancestors');

    // It has to come before any script or stylesheet to protect them.
    expect(strpos($response->getContent(), 'http-equiv="Content-Security-Policy"'))
        ->toBeLessThan(strpos($response->getContent(), '<script') ?: PHP_INT_MAX)
        ->toBeLessThan(strpos($response->getContent(), '<link') ?: PHP_INT_MAX)
        ->toBeLessThan(strpos($response->getContent(), '<style') ?: PHP_INT_MAX);
});

test('every request gets a fresh nonce', function () {
    preg_match("/'nonce-([^']+)'/", cspOf($this->get(route('login'))), $first);
    preg_match("/'nonce-([^']+)'/", cspOf($this->get(route('login'))), $second);

    expect($first[1])->not->toBe($second[1]);
});

test('signed-in pages get the CSP', function () {
    expect(cspOf($this->actingAs(User::factory()->create())->get(route('overview'))))
        ->toContain("default-src 'self'");
});

test('JSON responses carry no CSP', function () {
    $this->getJson('/up')->assertHeaderMissing('Content-Security-Policy');
});

test('pages tell search engines not to index them', function () {
    $response = $this->get(route('login'));

    $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $response->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

test('responses outside the web group are not indexed either', function () {
    $this->get('/up')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

test('robots.txt disallows everything', function () {
    expect(file_get_contents(public_path('robots.txt')))->toContain("Disallow: /\n");
});

test('session cookies are HttpOnly, SameSite=Lax and scoped to the app path', function () {
    config(['session.path' => '/fingerprint', 'session.secure' => true]);

    $cookie = collect($this->get(route('login'))->headers->getCookies())
        ->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));

    expect($cookie)->not->toBeNull()
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->isSecure())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('lax')
        ->and($cookie->getPath())->toBe('/fingerprint');
});
