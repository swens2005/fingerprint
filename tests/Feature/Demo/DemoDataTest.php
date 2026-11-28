<?php

use App\Categorize\Categorizer;
use App\Categorize\Group;
use App\Demo\DemoData;
use App\Demo\Household;
use App\Import\AbnAmro\DescriptionParser;
use App\Import\BankRow;
use App\Models\Account;
use App\Models\Budget;
use App\Models\BudgetLine;
use App\Models\Category;
use App\Models\Import;
use App\Models\RecurringPayment;
use App\Models\Transaction;
use Carbon\CarbonImmutable;

function demoDay(): CarbonImmutable
{
    return CarbonImmutable::parse('2026-11-27', 'UTC');
}

test('the household covers 18 months and ends on the given day', function () {
    $rows = (new Household)->rows(demoDay());
    $dates = array_map(fn (BankRow $row): string => $row->bookedOn->toDateString(), $rows);

    expect(min($dates))->toBe('2025-06-01')
        ->and(max($dates))->toBeLessThanOrEqual('2026-11-27')
        ->and(max($dates))->toBeGreaterThanOrEqual('2026-11-24')
        ->and($dates)->toBe(collect($dates)->sort()->values()->all())
        ->and(count($rows))->toBeGreaterThan(400);
});

test('the same end day always gives the same lines', function () {
    expect((new Household)->rows(demoDay()))->toEqual((new Household)->rows(demoDay()));
});

test('a later end day in the same month only adds days', function () {
    $earlier = (new Household)->rows(CarbonImmutable::parse('2026-11-10', 'UTC'));
    $later = (new Household)->rows(demoDay());

    expect(array_slice($later, 0, count($earlier)))->toEqual($earlier)
        ->and(count($later))->toBeGreaterThan(count($earlier));
});

test('running balances are right from the first line to the last', function () {
    $rows = (new Household)->rows(demoDay());
    $balance = $rows[0]->startBalanceCents;

    foreach ($rows as $row) {
        expect($row->startBalanceCents)->toBe($balance)
            ->and($row->endBalanceCents)->toBe($balance + $row->amountCents);

        $balance = $row->endBalanceCents;
    }
});

test('every line is in one of the bank\'s layouts and gets a name', function () {
    $parser = new DescriptionParser;
    $kinds = [];

    foreach ((new Household)->rows(demoDay()) as $row) {
        $parsed = $parser->parse($row->description);
        $kinds[$parsed->kind] = true;

        expect($parsed->counterparty)->not->toBe('');
    }

    expect(array_keys($kinds))->toEqualCanonicalizing([
        'SEPA Overboeking', 'SEPA Incasso algemeen doorlopend', 'iDEAL', 'BEA', 'GEA', 'OTHER',
    ]);
});

test('filling an empty database gives the pages something to show', function () {
    $result = app(DemoData::class)->fill(demoDay());

    $all = Transaction::query()->count();
    $unsorted = Transaction::query()->whereNull('category_id')->count();

    expect($result->alreadyImported)->toBeFalse()
        ->and(Import::sole()->new_count)->toBe($all)
        ->and(Account::sole()->masked_number)->toBe('•••• 6789')
        ->and($unsorted)->toBeGreaterThan(5)
        ->and($unsorted * 10)->toBeLessThan($all)
        ->and(RecurringPayment::query()->where('amount_cents', '<', 0)->count())->toBeGreaterThan(8)
        ->and(RecurringPayment::query()->where('amount_cents', '>', 0)->where('name', Household::EMPLOYER)->count())->toBe(1)
        ->and(BudgetLine::query()->count())->toBe(count(DemoData::BUDGETS) * count(Budget::LEVELS));
});

test('every month has spending, and pay comes every four weeks', function () {
    app(DemoData::class)->fill(demoDay());

    $spending = Category::query()->get()->filter(fn (Category $category): bool => $category->group->isSpending())->modelKeys();

    $months = Transaction::query()
        ->whereIn('category_id', $spending)
        ->where('amount_cents', '<', 0)
        ->pluck('booked_on')
        ->map(fn (CarbonImmutable $date): string => $date->format('Y-m'))
        ->unique();

    $pay = Transaction::query()->where('counterparty', Household::EMPLOYER)->orderBy('booked_on')->get();

    expect($months)->toHaveCount(Household::MONTHS)
        ->and($pay->first()->category->group)->toBe(Group::Income)
        ->and((int) $pay[0]->booked_on->diffInDays($pay[1]->booked_on))->toBe(28)
        ->and(RecurringPayment::query()->where('name', Household::EMPLOYER)->sole()->interval_kind->value)->toBe('four_weeks');
});

test('the move is a one-off: by rule for the movers, by hand for the rest', function () {
    app(DemoData::class)->fill(demoDay());

    $oneOff = Category::query()->where('name', 'One-off costs')->sole();
    $inIt = Transaction::query()->where('category_id', $oneOff->id)->get();

    expect($inIt->where('category_source', Categorizer::BY_RULE)->pluck('counterparty')->unique()->all())->toBe([Household::MOVERS])
        ->and($inIt->where('category_source', Categorizer::BY_HAND)->count())->toBe(5)
        ->and($inIt->where('counterparty', Household::NEW_LANDLORD)->count())->toBe(1);

    // Applying the rules again leaves what was sorted by hand alone.
    app(Categorizer::class)->apply();

    expect(Transaction::query()->where('category_id', $oneOff->id)->count())->toBe($inIt->count());
});

test('rent follows the household to the new home', function () {
    app(DemoData::class)->fill(demoDay());

    $rent = Category::query()->where('name', 'Rent or mortgage')->sole();
    $payees = Transaction::query()->where('category_id', $rent->id)->orderBy('booked_on')->pluck('counterparty')->unique()->values()->all();

    expect($payees)->toBe([Household::OLD_LANDLORD, Household::NEW_LANDLORD]);
});

test('filling twice with the same day stores nothing twice', function () {
    app(DemoData::class)->fill(demoDay());
    $count = Transaction::query()->count();

    $again = app(DemoData::class)->fill(demoDay());

    expect($again->alreadyImported)->toBeTrue()
        ->and(Transaction::query()->count())->toBe($count)
        ->and(BudgetLine::query()->count())->toBe(count(DemoData::BUDGETS) * count(Budget::LEVELS));
});
