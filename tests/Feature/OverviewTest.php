<?php

use App\Categorize\Group;
use App\Models\Budget;
use App\Models\BudgetLine;
use App\Models\Category;
use App\Models\Import;
use App\Models\RecurringPayment;
use App\Models\Transaction;
use App\Models\User;
use App\Recurring\RecurringFinder;
use App\Support\Money\Money;
use Inertia\Testing\AssertableInertia;

// Every name, date and amount below is made up.

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    $this->book = function (Import $import, string $name, string $date, int $cents, ?Category $category = null): Transaction {
        return Transaction::factory()->for($import)->create([
            'counterparty' => $name, 'booked_on' => $date, 'amount_cents' => $cents,
            'category_id' => $category?->id, 'category_source' => $category ? 'manual' : null,
        ]);
    };
});

test('an empty app says nothing has been imported', function () {
    $this->get(route('overview'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('overview')
            ->where('transactions', 0)
            ->where('covers', null)
            ->where('lastImport', null)
            ->where('month', null)
            ->where('tubes', [])
            ->where('due', []));
});

test('the overview counts transactions, unsorted ones, categories and rules', function () {
    $import = Import::factory()->create();
    $category = Category::factory()->create();
    Transaction::factory()->for($import)->create(['booked_on' => '2026-01-03', 'category_id' => $category->id, 'category_source' => 'manual']);
    Transaction::factory()->for($import)->create(['booked_on' => '2026-03-28']);

    $this->get(route('overview'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('transactions', 2)
            ->where('unsorted', 1)
            ->where('categories', 1)
            ->where('rules', 0)
            ->where('covers', '3 Jan 2026 to 28 Mar 2026'));
});

test('the overview names the last import', function () {
    Import::factory()->create(['new_count' => 12, 'created_at' => '2026-03-01 10:00:00']);
    $last = Import::factory()->create(['new_count' => 40, 'created_at' => '2026-04-02 09:00:00']);
    ($this->book)($last, 'Corner Bakery', '2026-03-30', -450);

    $this->get(route('overview'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('lastImport', ['date' => '2 Apr 2026', 'new' => 40]));
});

test('the newest month is held against the budgets, largest spending first', function () {
    $import = Import::factory()->create();
    [$conservative, $normal] = Budget::levels()->all();

    $spend = function (string $name, int $march, ?int $budget) use ($import, $conservative, $normal): Category {
        $category = Category::factory()->create(['name' => $name, 'group' => Group::Food]);
        ($this->book)($import, 'Shop', '2026-02-10', -99_900, $category);
        ($this->book)($import, 'Shop', '2026-03-10', -$march, $category);

        if ($budget !== null) {
            BudgetLine::create(['budget_id' => $conservative->id, 'category_id' => $category->id, 'amount_cents' => $budget]);
            BudgetLine::create(['budget_id' => $normal->id, 'category_id' => $category->id, 'amount_cents' => $budget * 2]);
        }

        return $category;
    };

    $spend('Small', 1_000, 5_000);
    $spend('Large', 30_000, 10_000);
    $spend('Middle', 8_000, 5_000);
    $spend('Tiny', 500, 5_000);
    $spend('No budget', 50_000, null);

    $this->get(route('overview'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('month', 'Mar 2026')
            ->has('tubes', 3)
            // February's spending is not counted.
            ->where('tubes.0.name', 'Large')
            ->where('tubes.0.spent', '€300.00')
            ->where('tubes.0.tube.over', true)
            ->where('tubes.0.tube.says', 'Warning: over every budget that is set.')
            ->where('tubes.1.name', 'Middle')
            ->where('tubes.1.tube.says', 'Within the Normal budget.')
            ->where('tubes.2.name', 'Small')
            ->where('tubes.2.tube.says', 'Within the Conservative budget.'));
});

test('the overview lists what is due next', function () {
    $import = Import::factory()->create();
    $transfers = Category::factory()->create(['group' => Group::Transfers]);

    foreach (['2026-01', '2026-02', '2026-03'] as $month) {
        ($this->book)($import, 'Energy Company', "{$month}-05", -9_000);
        ($this->book)($import, 'Example Employer', "{$month}-24", 210_000);
        ($this->book)($import, 'Own Savings', "{$month}-02", -20_000, $transfers);
        ($this->book)($import, 'Sports Club', "{$month}-15", -2_500);
    }
    // Stopped long ago: its next payment is far in the past.
    foreach (['2025-06', '2025-07', '2025-08'] as $month) {
        ($this->book)($import, 'Old Magazine', "{$month}-12", -700);
    }

    app(RecurringFinder::class)->refresh();
    RecurringPayment::query()->where('name', 'Sports Club')->update(['is_hidden' => true]);

    $this->get(route('overview'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('due', 2)
            ->where('due.0.name', 'Energy Company')
            ->where('due.0.amount', Money::format(-9_000))
            ->where('due.0.interval', 'Every month')
            ->where('due.0.next', '5 Apr')
            ->where('due.0.nextIso', '2026-04-05')
            ->where('due.1.name', 'Example Employer')
            ->where('due.1.amount', '€2,100.00'));
});
