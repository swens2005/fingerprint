<?php

use App\Categorize\Group;
use App\Models\Category;
use App\Models\Import;
use App\Models\Transaction;
use App\Models\User;
use App\Reports\Period;
use App\Reports\PeriodComparison;
use Inertia\Testing\AssertableInertia;

// Every amount below is made up.

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $import = Import::factory()->create();

    $category = fn (string $name, Group $group, int $position, bool $oneOff = false): Category => Category::factory()
        ->create(['name' => $name, 'group' => $group, 'position' => $position, 'is_one_off' => $oneOff]);

    $salary = $category('Salary', Group::Income, 1);
    $own = $category('Own accounts', Group::Transfers, 2);
    $rent = $category('Rent', Group::Bills, 3);
    $this->groceries = $category('Groceries', Group::Food, 4);
    $gym = $category('Gym', Group::Extras, 5);
    $streaming = $category('Streaming', Group::Extras, 6);
    $moving = $category('Moving', Group::Extras, 7, oneOff: true);

    $book = function (string $date, int $cents, ?Category $category) use ($import): void {
        Transaction::factory()->for($import)->create([
            'booked_on' => $date, 'amount_cents' => $cents, 'category_id' => $category?->id,
        ]);
    };

    // First period: January and February. Second: March and April.
    foreach (['2026-01', '2026-02', '2026-03', '2026-04'] as $month) {
        $book("{$month}-01", 250_000, $salary);
        $book("{$month}-28", -20_000, $own);
    }

    $book('2026-01-02', -95_000, $rent);
    $book('2026-02-02', -95_000, $rent);
    $book('2026-03-02', -100_000, $rent);
    $book('2026-04-02', -100_000, $rent);

    $book('2026-01-10', -40_000, $this->groceries);
    $book('2026-02-10', -44_000, $this->groceries);
    $book('2026-03-10', -30_000, $this->groceries);
    $book('2026-04-30', -30_000, $this->groceries);

    $book('2026-01-05', -3_000, $gym);
    $book('2026-02-05', -3_000, $gym);
    $book('2026-04-12', -1_300, $streaming);
    $book('2026-03-15', -120_000, $moving);
    $book('2026-01-20', -1_000, null);
});

function compare(bool $withOneOff = true): array
{
    return app(PeriodComparison::class)->build(Period::from('2026-01', '2026-02'), Period::from('2026-03', '2026-04'), $withOneOff);
}

test('each category gets its monthly average in both periods, largest change first', function () {
    $data = compare();
    $lines = collect($data['spending'])->keyBy('name');

    expect($lines->keys()->all())->toBe(['Moving', 'Groceries', 'Rent', 'Gym', 'Streaming', 'Unsorted'])
        ->and($lines['Groceries'])->toMatchArray(['first' => 42_000, 'second' => 30_000, 'difference' => -12_000, 'status' => 'both', 'group' => 'Food'])
        ->and($lines['Rent'])->toMatchArray(['first' => 95_000, 'second' => 100_000, 'difference' => 5_000, 'status' => 'both'])
        ->and($lines['Groceries']['id'])->toBe($this->groceries->id);
});

test('a category in only one period is new or gone', function () {
    $lines = collect(compare()['spending'])->keyBy('name');

    expect($lines['Streaming'])->toMatchArray(['first' => 0, 'second' => 650, 'difference' => 650, 'status' => 'new'])
        ->and($lines['Gym'])->toMatchArray(['first' => 3_000, 'second' => 0, 'difference' => -3_000, 'status' => 'gone'])
        ->and($lines['Moving'])->toMatchArray(['second' => 60_000, 'status' => 'new', 'oneOff' => true])
        ->and($lines['Unsorted'])->toMatchArray(['id' => null, 'first' => 500, 'second' => 0, 'status' => 'gone']);
});

test('income is apart, transfers are in neither list, and the totals match the report', function () {
    $data = compare();

    expect(collect($data['income'])->pluck('name')->all())->toBe(['Salary'])
        ->and($data['income'][0])->toMatchArray(['first' => 250_000, 'second' => 250_000, 'difference' => 0, 'status' => 'both'])
        ->and(collect($data['spending'])->pluck('name')->all())->not->toContain('Own accounts')
        ->and($data['spendingTotals'])->toBe(['first' => 140_500, 'second' => 190_650, 'difference' => 50_150])
        ->and($data['incomeTotals'])->toBe(['first' => 250_000, 'second' => 250_000, 'difference' => 0]);
});

test('unsorted money that came in is in the income list, not in spending', function () {
    Transaction::factory()->for(Import::query()->firstOrFail())->create([
        'booked_on' => '2026-03-20', 'amount_cents' => 8_000, 'category_id' => null,
    ]);

    $data = compare();
    $income = collect($data['income'])->keyBy('name');
    $spending = collect($data['spending'])->keyBy('name');

    expect($income['Unsorted'])->toMatchArray(['id' => null, 'first' => 0, 'second' => 4_000, 'difference' => 4_000, 'status' => 'new'])
        ->and($spending['Unsorted'])->toMatchArray(['id' => null, 'first' => 500, 'second' => 0, 'status' => 'gone'])
        ->and($data['incomeTotals'])->toBe(['first' => 250_000, 'second' => 254_000, 'difference' => 4_000])
        ->and($data['spendingTotals'])->toBe(['first' => 140_500, 'second' => 190_650, 'difference' => 50_150]);
});

test('one-off categories can be left out', function () {
    $data = compare(withOneOff: false);

    expect(collect($data['spending'])->pluck('name')->all())->toBe(['Groceries', 'Rent', 'Gym', 'Streaming', 'Unsorted'])
        ->and($data['spendingTotals'])->toBe(['first' => 140_500, 'second' => 130_650, 'difference' => -9_850]);
});

test('the page writes the difference out in words', function () {
    $this->get(route('compare.index', ['from' => '2026-01', 'to' => '2026-02', 'from2' => '2026-03', 'to2' => '2026-04']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('compare/index')
            ->where('first', ['from' => '2026-01', 'to' => '2026-02', 'label' => 'Jan 2026 to Feb 2026'])
            ->where('second.label', 'Mar 2026 to Apr 2026')
            ->where('withOneOff', true)
            ->where('spending.0.name', 'Moving')
            ->where('spending.0.first', '€0.00')
            ->where('spending.0.second', '€600.00')
            ->where('spending.0.difference', '€600.00 more a month')
            ->where('spending.0.status', 'New')
            ->where('spending.0.oneOff', true)
            ->where('spending.1.name', 'Groceries')
            ->where('spending.1.difference', '€120.00 less a month')
            ->where('spending.1.status', null)
            ->where('spending.3.status', 'Gone')
            ->where('income.0.difference', 'No change')
            ->where('spendingTotals', ['first' => '€1,405.00', 'second' => '€1,906.50', 'difference' => '€501.50 more a month']));

    $this->get(route('compare.index', ['from' => '2026-01', 'to' => '2026-02', 'from2' => '2026-03', 'to2' => '2026-04', 'one_off' => '0']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('withOneOff', false)
            ->has('spending', 5)
            ->where('spendingTotals.difference', '€98.50 less a month'));
});

test('without a choice the last three months are compared with the three before', function (array $query) {
    // The data ends in April 2026.
    $this->get(route('compare.index', $query))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('first.from', '2025-11')
            ->where('first.to', '2026-01')
            ->where('second.from', '2026-02')
            ->where('second.to', '2026-04'));
})->with([
    'nothing' => [[]],
    'nonsense' => [['from' => 'soon', 'to' => '2026-13', 'from2' => "2026-03'; drop table", 'to2' => '']],
]);

test('a period the wrong way round is turned, and periods may overlap', function () {
    $this->get(route('compare.index', ['from' => '2026-02', 'to' => '2026-01', 'from2' => '2026-02', 'to2' => '2026-02']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('first.from', '2026-01')
            ->where('first.to', '2026-02')
            ->where('second.label', 'February 2026'));
});

test('a short history gives short default periods', function () {
    Transaction::query()->where('booked_on', '<', '2026-04-01')->delete();

    expect(Period::default()->tail(3)->months())->toBe(['2026-04'])
        ->and(Period::default()->tail(3)->before()->months())->toBe(['2026-03'])
        ->and(Period::from('2026-01', '2026-06')->tail(2)->months())->toBe(['2026-05', '2026-06'])
        ->and(Period::from('2026-01', '2026-06')->before()->months())->toBe(['2025-07', '2025-08', '2025-09', '2025-10', '2025-11', '2025-12']);
});

test('an empty app gets an empty comparison', function () {
    Transaction::query()->delete();

    $this->get(route('compare.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('spending', 0)
            ->has('income', 0)
            ->where('spendingTotals.difference', 'No change'));
});

test('guests cannot compare', function () {
    auth()->logout();

    $this->get(route('compare.index'))->assertRedirect(route('login'));
});
