<?php

use App\Categorize\Group;
use App\Models\Budget;
use App\Models\BudgetLine;
use App\Models\Category;
use App\Models\Import;
use App\Models\Transaction;
use App\Models\User;
use App\Reports\BudgetComparison;
use App\Reports\MonthlyReport;
use App\Reports\Period;
use Inertia\Testing\AssertableInertia;

// Every amount below is made up.

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->import = Import::factory()->create();

    $this->salary = Category::factory()->create(['name' => 'Salary', 'group' => Group::Income, 'position' => 1]);
    $this->savings = Category::factory()->create(['name' => 'Own accounts', 'group' => Group::Transfers, 'position' => 2]);
    $this->rent = Category::factory()->create(['name' => 'Rent', 'group' => Group::Bills, 'position' => 3]);
    $this->groceries = Category::factory()->create(['name' => 'Groceries', 'group' => Group::Food, 'position' => 4]);
    $this->moving = Category::factory()->create(['name' => 'Moving', 'group' => Group::Extras, 'position' => 5, 'is_one_off' => true]);

    $book = function (string $date, int $cents, ?Category $category): void {
        Transaction::factory()->for($this->import)->create([
            'booked_on' => $date, 'amount_cents' => $cents, 'category_id' => $category?->id,
            'category_source' => $category === null ? null : 'rule',
        ]);
    };

    foreach (['2026-01', '2026-02', '2026-03'] as $month) {
        $book("{$month}-01", 250_000, $this->salary);
        $book("{$month}-02", -95_000, $this->rent);
        $book("{$month}-28", -20_000, $this->savings);
    }

    $book('2026-01-10', -30_000, $this->groceries);
    $book('2026-01-20', -10_050, $this->groceries);
    $book('2026-02-10', -45_000, $this->groceries);
    $book('2026-02-11', 5_000, $this->groceries); // a refund
    $book('2026-02-15', -120_000, $this->moving);
    $book('2026-03-31', -1_234, null);
    $book('2025-12-31', -99_999, $this->groceries); // outside the period
});

function period(string $from = '2026-01', string $to = '2026-03'): Period
{
    return Period::from($from, $to);
}

test('the report sums each category per month, net of refunds', function () {
    $report = app(MonthlyReport::class)->build(period());
    $rows = collect($report['sections'])->flatMap(fn ($section) => $section['rows'])->keyBy('name');

    expect($report['months'])->toBe(['2026-01', '2026-02', '2026-03'])
        ->and($rows['Groceries']['cells'])->toBe([-40_050, -40_000, 0])
        ->and($rows['Groceries']['total'])->toBe(-80_050)
        ->and($rows['Groceries']['average'])->toBe(-26_683)
        ->and($rows['Rent']['cells'])->toBe([-95_000, -95_000, -95_000])
        ->and($rows['Moving']['oneOff'])->toBeTrue()
        ->and($report['unsorted']['cells'])->toBe([0, 0, -1_234]);
});

test('income, spending and what is left leave transfers out and count unsorted money', function () {
    $report = app(MonthlyReport::class)->build(period());

    expect($report['income']['cells'])->toBe([250_000, 250_000, 250_000])
        ->and($report['spending']['cells'])->toBe([-135_050, -255_000, -96_234])
        ->and($report['net']['cells'])->toBe([114_950, -5_000, 153_766])
        ->and($report['net']['total'])->toBe(263_716)
        ->and($report['leftOut'])->toBe(0)
        ->and(collect($report['sections'])->pluck('label')->all())
        ->toBe(['Income', 'Transfers between own accounts', 'Bills', 'Food', 'Extras']);
});

test('unsorted money that came in counts as income, not as less spending', function () {
    Transaction::factory()->for($this->import)->create([
        'booked_on' => '2026-03-15', 'amount_cents' => 7_000, 'category_id' => null,
    ]);

    $report = app(MonthlyReport::class)->build(period());

    // The row is net, as every category row is.
    expect($report['unsorted']['cells'])->toBe([0, 0, 5_766])
        ->and($report['unsortedIn']['cells'])->toBe([0, 0, 7_000])
        ->and($report['unsortedOut']['cells'])->toBe([0, 0, -1_234])
        ->and($report['income']['cells'])->toBe([250_000, 250_000, 257_000])
        ->and($report['spending']['cells'])->toBe([-135_050, -255_000, -96_234])
        ->and($report['net']['total'])->toBe(270_716);
});

test('one-off categories can be left out, and the report says how much that was', function () {
    $report = app(MonthlyReport::class)->build(period(), withOneOff: false);

    expect($report['spending']['cells'])->toBe([-135_050, -135_000, -96_234])
        ->and($report['leftOut'])->toBe(-120_000)
        ->and(collect($report['sections'])->pluck('label')->all())->not->toContain('Extras');
});

test('a period is whole months, turned the right way round and never too long', function () {
    expect(period('2026-03', '2026-01')->months())->toBe(['2026-01', '2026-02', '2026-03'])
        ->and(period('2026-02', '2026-02')->label())->toBe('February 2026')
        ->and(period()->label())->toBe('Jan 2026 to Mar 2026')
        ->and(period('2020-01', '2026-03')->count())->toBe(36)
        ->and(period('2026-01', '2026-03')->endDate())->toBe('2026-03-31');
});

test('a missing or wrong period falls back to the months that have transactions', function (?string $from, ?string $to) {
    // Data runs from December 2025 to March 2026: fewer than six months.
    expect(Period::from($from, $to)->months())->toBe(['2025-12', '2026-01', '2026-02', '2026-03']);
})->with([
    'nothing' => [null, null],
    'nonsense' => ['soon', '2026-13'],
    'a date, not a month' => ['2026-01-15', "2026-03'; drop table"],
]);

test('the report page gets formatted amounts for the chosen months', function () {
    $this->get(route('reports.index', ['from' => '2026-01', 'to' => '2026-03', 'one_off' => '0']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('reports/index')
            ->where('from', '2026-01')
            ->where('to', '2026-03')
            ->where('withOneOff', false)
            ->where('months.0.label', 'Jan 2026')
            ->where('income.cells.0', '€2,500.00')
            ->where('spending.cells.0', '−€1,350.50')
            ->where('net.average', '€1,279.05')
            ->where('leftOut', '−€1,200.00')
            ->where('unsorted.total', '−€12.34')
            ->where('sections.0.rows.0.name', 'Salary'));

    $this->get(route('reports.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('withOneOff', true)->where('leftOut', null)->where('from', '2025-12'));
});

test('an empty app gets an empty report', function () {
    Transaction::query()->delete();

    $this->get(route('reports.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('unsorted', null)->where('income.total', '€0.00'));
});

// Budgets

test('there are always three budget levels, made once', function () {
    expect(Budget::levels()->pluck('name')->all())->toBe(['Conservative', 'Normal', 'Extravagant'])
        ->and(Budget::levels())->toHaveCount(3)
        ->and(Budget::count())->toBe(3);
});

test('each level is compared with the monthly average that was spent', function () {
    [$conservative, $normal] = Budget::levels()->all();
    BudgetLine::create(['budget_id' => $conservative->id, 'category_id' => $this->groceries->id, 'amount_cents' => 20_000]);
    BudgetLine::create(['budget_id' => $normal->id, 'category_id' => $this->groceries->id, 'amount_cents' => 30_000]);
    BudgetLine::create(['budget_id' => $normal->id, 'category_id' => $this->rent->id, 'amount_cents' => 95_000]);

    $data = app(BudgetComparison::class)->build(period());
    $lines = collect($data['lines'])->keyBy('name');

    expect($lines->keys()->all())->toBe(['Rent', 'Groceries', 'Moving'])
        ->and($lines['Groceries']['spent'])->toBe(26_683)
        ->and($lines['Groceries']['levels'][0])->toBe(['budgetId' => $conservative->id, 'amount' => 20_000, 'difference' => 6_683])
        ->and($lines['Groceries']['levels'][1]['difference'])->toBe(-3_317)
        ->and($lines['Groceries']['levels'][2])->toMatchArray(['amount' => null, 'difference' => null])
        ->and($lines['Rent']['levels'][1]['difference'])->toBe(0)
        ->and($data['income'])->toBe(250_000)
        ->and($data['spent'])->toBe(95_000 + 26_683 + 40_000)
        // A level's total is compared with spending in the categories it sets.
        ->and($data['budgets'][1])->toMatchArray(['name' => 'Normal', 'total' => 125_000, 'spentOnBudgeted' => 121_683, 'difference' => -3_317])
        ->and($data['budgets'][2])->toMatchArray(['total' => 0, 'difference' => 0]);
});

test('the budgets page says over or under in words', function () {
    [$conservative, $normal] = Budget::levels()->all();
    BudgetLine::create(['budget_id' => $conservative->id, 'category_id' => $this->groceries->id, 'amount_cents' => 20_000]);
    BudgetLine::create(['budget_id' => $normal->id, 'category_id' => $this->groceries->id, 'amount_cents' => 30_050]);

    $this->get(route('budgets.index', ['from' => '2026-01', 'to' => '2026-03']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('budgets/index')
            ->has('budgets', 3)
            ->where('lines.1.name', 'Groceries')
            ->where('lines.1.spent', '€266.83')
            ->where('lines.1.levels.0.input', '200')
            ->where('lines.1.levels.0.verdict', 'Over by €66.83')
            ->where('lines.1.levels.0.over', true)
            ->where('lines.1.levels.1.input', '300.50')
            ->where('lines.1.levels.1.verdict', 'Under by €33.67')
            ->where('lines.1.levels.2.verdict', null)
            ->where('budgets.0.total', '€200.00')
            ->where('budgets.0.verdict', 'Over by €66.83')
            ->where('budgets.0.leftOfIncome', '€2,300.00')
            ->where('budgets.2.verdict', null)
            ->where('income', '€2,500.00'));
});

test('a category with budgets gets a test tube, one without does not', function () {
    [$conservative, $normal] = Budget::levels()->all();
    BudgetLine::create(['budget_id' => $conservative->id, 'category_id' => $this->groceries->id, 'amount_cents' => 20_000]);
    BudgetLine::create(['budget_id' => $normal->id, 'category_id' => $this->groceries->id, 'amount_cents' => 30_050]);

    $this->get(route('budgets.index', ['from' => '2026-01', 'to' => '2026-03']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('lines.0.tube', null)
            ->where('lines.1.groupKey', 'food')
            ->where('lines.1.tube.fill', 792)
            ->where('lines.1.tube.over', false)
            ->where('lines.1.tube.marks', [
                ['name' => 'Conservative', 'at' => 594],
                ['name' => 'Normal', 'at' => 892],
            ])
            ->where('lines.1.tube.label', '€266.83 spent a month. Budgets: Conservative €200.00, Normal €300.50.')
            ->where('lines.1.tube.says', 'Within the Normal budget.'));
});

test('amounts are saved as cents, changed and cleared', function () {
    [$conservative, $normal] = Budget::levels()->all();
    BudgetLine::create(['budget_id' => $normal->id, 'category_id' => $this->rent->id, 'amount_cents' => 90_000]);

    $this->from(route('budgets.index'))
        ->put(route('budgets.update'), ['amounts' => [
            $conservative->id => [$this->groceries->id => '1.250,50', $this->rent->id => ''],
            $normal->id => [$this->groceries->id => '400', $this->rent->id => ''],
        ]])
        ->assertRedirect(route('budgets.index'))
        ->assertInertiaFlash('toast.message', 'Budgets saved.');

    expect(BudgetLine::query()->orderBy('budget_id')->get(['budget_id', 'category_id', 'amount_cents'])->toArray())->toBe([
        ['budget_id' => $conservative->id, 'category_id' => $this->groceries->id, 'amount_cents' => 125_050],
        ['budget_id' => $normal->id, 'category_id' => $this->groceries->id, 'amount_cents' => 40_000],
    ]);
});

test('one wrong amount saves nothing and marks its own field', function (string $text) {
    [$conservative] = Budget::levels()->all();

    $this->put(route('budgets.update'), ['amounts' => [$conservative->id => [$this->groceries->id => $text, $this->rent->id => '900']]])
        ->assertSessionHasErrors("amounts.{$conservative->id}.{$this->groceries->id}");

    expect(BudgetLine::count())->toBe(0);
})->with(['words' => ['a lot'], 'negative' => ['-50'], 'three decimals' => ['12.345.6'], 'too large' => ['99999999999']]);

test('amounts for a budget or category that does not exist are ignored', function () {
    [$conservative] = Budget::levels()->all();

    $this->put(route('budgets.update'), ['amounts' => [999 => [$this->groceries->id => '5'], $conservative->id => [999 => '5']]])
        ->assertSessionHasNoErrors();
    $this->put(route('budgets.update'), ['amounts' => 'nonsense'])->assertSessionHasNoErrors();

    expect(BudgetLine::count())->toBe(0);
});

test('guests see neither reports nor budgets', function () {
    auth()->logout();

    $this->get(route('reports.index'))->assertRedirect(route('login'));
    $this->put(route('budgets.update'), [])->assertRedirect(route('login'));
});
