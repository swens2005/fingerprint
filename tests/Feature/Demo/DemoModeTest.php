<?php

use App\Demo\Demo;
use App\Demo\DemoData;
use App\Models\Category;
use App\Models\Import;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;
use Tests\Support\BankExportBuilder;

/*
 * Story 21: the public demo. The same code with FINGERPRINT_DEMO on, as a
 * separate copy with a made-up household (docs/decisions/0006-public-demo.md).
 */

/** Restarts the app with demo mode on, as the demo's environment does. */
function bootDemo(): void
{
    putenv('FINGERPRINT_DEMO=true');
    $_ENV['FINGERPRINT_DEMO'] = 'true';
    $_SERVER['FINGERPRINT_DEMO'] = 'true';
    test()->refreshApplication();
}

afterEach(function () {
    putenv('FINGERPRINT_DEMO');
    unset($_ENV['FINGERPRINT_DEMO'], $_SERVER['FINGERPRINT_DEMO']);
    BankExportBuilder::cleanUp();
});

function demoVisitor(): User
{
    return User::factory()->create(['name' => Demo::VISITOR_NAME, 'email' => Demo::VISITOR_EMAIL]);
}

test('"Open the lab" signs a visitor in as the demo visitor', function () {
    config(['fingerprint.demo' => true]);
    $visitor = demoVisitor();

    $this->post(route('demo.enter'))->assertRedirect(route('overview'));

    $this->assertAuthenticatedAs($visitor);
});

test('the real app has no "Open the lab"', function () {
    demoVisitor();

    $this->post(route('demo.enter'))->assertNotFound();
    $this->assertGuest();
});

test('while the demo is being reset the button says so', function () {
    config(['fingerprint.demo' => true]);

    $this->post(route('demo.enter'))->assertStatus(503);
    $this->assertGuest();
});

test('pages tell the front end whether this is the demo', function (bool $demo) {
    config(['fingerprint.demo' => $demo]);

    $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('demo', $demo));

    $this->actingAs(demoVisitor())
        ->get(route('categories.index'))
        ->assertInertia(fn (Assert $page) => $page->where('demo', $demo));
})->with([true, false]);

test('the demo takes no file from a visitor', function () {
    config(['fingerprint.demo' => true]);
    $this->actingAs(demoVisitor());

    $path = BankExportBuilder::make()->card('20260103', -1250, 'Corner Bakery')->save();

    $this->from(route('imports.index'))
        ->post(route('imports.store'), ['file' => new UploadedFile($path, 'export.xls', 'application/vnd.ms-excel', null, true)])
        ->assertRedirect(route('imports.index'))
        ->assertInertiaFlash('toast.message', Demo::OFF);

    expect(Import::query()->count())->toBe(0)
        ->and(Transaction::query()->count())->toBe(0);
});

test('the shared account\'s settings are off in the demo', function () {
    config(['fingerprint.demo' => true]);
    $this->actingAs(demoVisitor());

    $this->get('/settings')->assertRedirect(route('overview'));
    $this->get(route('security.edit'))->assertRedirect(route('overview'));
});

test('the demo has no two-factor', function () {
    expect(Features::enabled(Features::twoFactorAuthentication()))->toBeTrue();

    bootDemo();

    expect(Features::enabled(Features::twoFactorAuthentication()))->toBeFalse()
        ->and(Demo::on())->toBeTrue();
});

test('the rest works in the demo as in the real app', function () {
    config(['fingerprint.demo' => true]);
    $this->actingAs(demoVisitor());

    $category = Category::factory()->create();
    $transaction = Transaction::factory()->create(['category_id' => null]);

    $this->patch(route('transactions.categorize', $transaction), ['category_id' => $category->id])->assertRedirect();

    expect($transaction->refresh()->category_id)->toBe($category->id);

    foreach (['overview', 'reports.index', 'compare.index', 'budgets.index', 'recurring.index', 'transactions.index', 'rules.index', 'imports.index'] as $page) {
        $this->get(route($page))->assertOk();
    }
});

test('filling the demo makes the visitor, with a password nobody knows', function () {
    app(DemoData::class)->fill(CarbonImmutable::parse('2026-11-27', 'UTC'));
    app(DemoData::class)->fill(CarbonImmutable::parse('2026-11-27', 'UTC'));

    $visitor = User::sole();

    expect($visitor->email)->toBe(Demo::VISITOR_EMAIL)
        ->and($visitor->name)->toBe(Demo::VISITOR_NAME)
        ->and(Hash::isHashed($visitor->password))->toBeTrue()
        ->and(strlen($visitor->password))->toBeGreaterThan(50);
});

test('the reset refuses to run outside the demo', function () {
    $keep = Category::factory()->create();

    $this->artisan('fingerprint:demo-reset')
        ->expectsOutputToContain('Demo mode is off')
        ->assertFailed();

    expect($keep->fresh())->not->toBeNull();
});

test('in production the reset refuses a database that is not named as a demo', function () {
    config(['fingerprint.demo' => true]);
    app()->detectEnvironment(fn () => 'production');
    $keep = Category::factory()->create();

    $this->artisan('fingerprint:demo-reset')
        ->expectsOutputToContain('does not contain "demo"')
        ->assertFailed();

    expect($keep->fresh())->not->toBeNull();
});

test('destructive database commands stay blocked in production, except in the demo', function () {
    expect(Demo::blocksDestructiveCommands(production: true))->toBeTrue()
        ->and(Demo::blocksDestructiveCommands(production: false))->toBeFalse();

    config(['fingerprint.demo' => true]);

    expect(Demo::blocksDestructiveCommands(production: true))->toBeFalse();
});

test('the real app has no schedule', function () {
    expect(app(Schedule::class)->events())->toBe([]);
});

test('the demo resets itself every night at three, Amsterdam time', function () {
    bootDemo();

    $events = collect(app(Schedule::class)->events());

    expect($events)->toHaveCount(1);

    /** @var Event $reset */
    $reset = $events->first();

    expect($reset->command)->toContain('fingerprint:demo-reset')
        ->and($reset->expression)->toBe('0 3 * * *')
        ->and((string) $reset->timezone)->toBe('Europe/Amsterdam');
});
