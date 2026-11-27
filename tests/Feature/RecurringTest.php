<?php

use App\Categorize\Group;
use App\Import\Importer;
use App\Models\Category;
use App\Models\Import;
use App\Models\RecurringPayment;
use App\Models\Transaction;
use App\Models\User;
use App\Recurring\Interval;
use App\Recurring\RecurringFinder;
use Inertia\Testing\AssertableInertia;
use Tests\Support\BankExportBuilder;

// Every name, date and amount below is made up.

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->import = Import::factory()->create();

    $this->book = function (string $name, string $date, int $cents, ?Category $category = null): Transaction {
        return Transaction::factory()->for($this->import)->create([
            'counterparty' => $name, 'booked_on' => $date, 'amount_cents' => $cents, 'category_id' => $category?->id,
        ]);
    };

    $this->monthly = function (string $name, int $cents, array $months, string $day = '05', ?Category $category = null): void {
        foreach ($months as $month) {
            ($this->book)($name, "{$month}-{$day}", $cents, $category);
        }
    };
});

afterEach(fn () => BankExportBuilder::cleanUp());

test('the list is worked out from the transactions and kept in the table', function () {
    ($this->monthly)('Energy Company', -9_000, ['2026-01', '2026-02', '2026-03']);
    ($this->book)('Corner Bakery', '2026-03-06', -450);

    expect(app(RecurringFinder::class)->refresh())->toBe(1);

    $energy = RecurringPayment::sole();

    expect($energy->name)->toBe('Energy Company')
        ->and($energy->name_key)->toBe('energy company')
        ->and($energy->amount_cents)->toBe(-9_000)
        ->and($energy->interval_kind)->toBe(Interval::Monthly)
        ->and($energy->occurrences)->toBe(3)
        ->and($energy->last_seen->toDateString())->toBe('2026-03-05')
        ->and($energy->expected_next->toDateString())->toBe('2026-04-05')
        ->and($energy->lastTransaction?->booked_on->toDateString())->toBe('2026-03-05')
        ->and($energy->is_hidden)->toBeFalse();
});

test('the page lists spending, income and transfers apart, with what it adds up to a month', function () {
    $salary = Category::factory()->create(['name' => 'Salary', 'group' => Group::Income]);
    $own = Category::factory()->create(['name' => 'Own accounts', 'group' => Group::Transfers]);
    $bills = Category::factory()->create(['name' => 'Energy', 'group' => Group::Bills]);

    ($this->monthly)('Energy Company', -9_000, ['2026-01', '2026-02', '2026-03'], '05', $bills);
    ($this->monthly)('Savings Account', -20_000, ['2026-01', '2026-02', '2026-03'], '26', $own);
    ($this->book)('Insurer', '2025-03-10', -24_000);
    ($this->book)('Insurer', '2026-03-10', -24_000);

    // Paid every four weeks: 13 times a year.
    foreach (['2026-01-02', '2026-01-30', '2026-02-27', '2026-03-27'] as $date) {
        ($this->book)('Employer Ltd', $date, 240_000, $salary);
    }

    $this->get(route('recurring.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('recurring/index')
            ->where('asOf', '27 Mar 2026')
            ->has('spending', 2)
            ->where('spending.0.name', 'Energy Company')
            ->where('spending.0.amount', '€90.00')
            ->where('spending.0.aMonth', '€90.00')
            ->where('spending.0.interval', 'Every month')
            ->where('spending.0.times', 3)
            ->where('spending.0.category', 'Energy')
            ->where('spending.0.last', '5 Mar 2026')
            ->where('spending.0.next', '5 Apr 2026')
            ->where('spending.0.nextIso', '2026-04-05')
            ->where('spending.0.late', false)
            ->where('spending.1.name', 'Insurer')
            ->where('spending.1.interval', 'Every year')
            ->where('spending.1.aMonth', '€20.00')
            ->where('spending.1.category', null)
            ->has('income', 1)
            ->where('income.0.name', 'Employer Ltd')
            ->where('income.0.amount', '€2,400.00')
            ->where('income.0.interval', 'Every four weeks')
            ->where('income.0.aMonth', '€2,600.00')
            ->has('transfers', 1)
            ->where('transfers.0.amount', '−€200.00')
            ->has('hidden', 0)
            ->where('spendingAMonth', '€110.00')
            ->where('incomeAMonth', '€2,600.00'));
});

test('a payment more than one interval late is marked and not counted', function () {
    ($this->monthly)('Gym', -3_000, ['2026-01', '2026-02', '2026-03']);
    ($this->monthly)('Energy Company', -9_000, ['2026-03', '2026-04', '2026-05'], '04');

    // Gym was expected on 5 April. On 5 May it is one interval late: not yet marked.
    ($this->book)('Corner Bakery', '2026-05-05', -450);

    $this->get(route('recurring.index'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('spending.0.name', 'Gym')
        ->where('spending.0.late', false)
        ->where('spendingAMonth', '€120.00'));

    ($this->book)('Corner Bakery', '2026-05-06', -450);

    $this->get(route('recurring.index'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('asOf', '6 May 2026')
        ->where('spending.0.name', 'Gym')
        ->where('spending.0.late', true)
        ->where('spending.1.late', false)
        ->where('spendingAMonth', '€90.00'));
});

test('the list is worked out again after every import', function () {
    $january = BankExportBuilder::make(123456789, 100_000)
        ->directDebit('20260105', -3_500, 'Energy Company', 'Advance January')
        ->directDebit('20260205', -3_500, 'Energy Company', 'Advance February');
    $march = BankExportBuilder::make(123456789, 93_000)
        ->directDebit('20260305', -3_500, 'Energy Company', 'Advance March');

    app(Importer::class)->import($january->save(), 'january.xls');

    expect(RecurringPayment::count())->toBe(0);

    app(Importer::class)->import($march->save(), 'march.xls');

    expect(RecurringPayment::sole()->only(['name', 'amount_cents', 'occurrences']))
        ->toBe(['name' => 'Energy Company', 'amount_cents' => -3_500, 'occurrences' => 3]);
});

test('data from before this page gets its list on the first visit', function () {
    ($this->monthly)('Energy Company', -9_000, ['2026-01', '2026-02', '2026-03']);

    expect(RecurringPayment::count())->toBe(0);

    $this->get(route('recurring.index'))->assertInertia(fn (AssertableInertia $page) => $page->has('spending', 1));

    expect(RecurringPayment::count())->toBe(1);
});

test('a payment can be hidden and shown again', function () {
    ($this->monthly)('Energy Company', -9_000, ['2026-01', '2026-02', '2026-03']);
    ($this->monthly)('Gym', -3_000, ['2026-01', '2026-02', '2026-03'], '06');
    app(RecurringFinder::class)->refresh();

    $gym = RecurringPayment::query()->where('name', 'Gym')->sole();

    $this->from(route('recurring.index'))
        ->patch(route('recurring.update', $gym), ['hidden' => '1'])
        ->assertRedirect(route('recurring.index'))
        ->assertInertiaFlash('toast.message', 'Hidden: Gym.');

    $this->get(route('recurring.index'))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('spending', 1)
        ->has('hidden', 1)
        ->where('hidden.0.name', 'Gym')
        ->where('hidden.0.amount', '−€30.00')
        ->where('spendingAMonth', '€90.00'));

    $this->patch(route('recurring.update', $gym), ['hidden' => '0'])
        ->assertInertiaFlash('toast.message', 'Shown again: Gym.');

    expect($gym->refresh()->is_hidden)->toBeFalse();
});

test('a hidden payment stays hidden when the list is worked out again', function () {
    ($this->monthly)('Insurer', -1_500, ['2026-01', '2026-02', '2026-03']);
    ($this->monthly)('Insurer', -12_000, ['2026-01', '2026-02', '2026-03']);
    app(RecurringFinder::class)->refresh();

    RecurringPayment::query()->where('amount_cents', -12_000)->sole()->update(['is_hidden' => true]);

    ($this->book)('Insurer', '2026-04-05', -1_500);
    ($this->book)('Insurer', '2026-04-05', -12_600);
    app(RecurringFinder::class)->refresh();

    expect(RecurringPayment::query()->orderBy('amount_cents')->get()->map->only(['amount_cents', 'occurrences', 'is_hidden'])->all())->toBe([
        ['amount_cents' => -12_000, 'occurrences' => 4, 'is_hidden' => true],
        ['amount_cents' => -1_500, 'occurrences' => 4, 'is_hidden' => false],
    ]);
});

test('hiding needs a yes or a no, and a payment that exists', function () {
    ($this->monthly)('Gym', -3_000, ['2026-01', '2026-02', '2026-03']);
    app(RecurringFinder::class)->refresh();

    $this->patch(route('recurring.update', RecurringPayment::sole()), ['hidden' => 'maybe'])->assertSessionHasErrors('hidden');
    $this->patch(route('recurring.update', RecurringPayment::sole()), [])->assertSessionHasErrors('hidden');
    $this->patch(route('recurring.update', 999_999), ['hidden' => '1'])->assertNotFound();

    expect(RecurringPayment::sole()->is_hidden)->toBeFalse();
});

test('an empty app gets an empty page', function () {
    $this->get(route('recurring.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('asOf', null)
            ->has('spending', 0)
            ->where('spendingAMonth', '€0.00'));
});

test('guests see no recurring payments', function () {
    ($this->monthly)('Gym', -3_000, ['2026-01', '2026-02', '2026-03']);
    app(RecurringFinder::class)->refresh();
    auth()->logout();

    $this->get(route('recurring.index'))->assertRedirect(route('login'));
    $this->patch(route('recurring.update', RecurringPayment::sole()), ['hidden' => '1'])->assertRedirect(route('login'));

    expect(RecurringPayment::sole()->is_hidden)->toBeFalse();
});
