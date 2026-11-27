<?php

use App\Recurring\Detector;
use App\Recurring\Interval;
use App\Recurring\Payment;
use App\Recurring\Series;
use Carbon\CarbonImmutable;

// Every name, date and amount below is made up.

/**
 * @param  list<array{string, string, int}>  $rows  name, date, cents
 * @return list<Series>
 */
function detect(array $rows): array
{
    $payments = [];

    foreach ($rows as $index => [$name, $date, $cents]) {
        $payments[] = new Payment($index + 1, $name, CarbonImmutable::parse($date, 'UTC'), $cents);
    }

    return (new Detector)->detect($payments);
}

test('a monthly bill is found, with its usual amount and next date', function () {
    $found = detect([
        ['Energy Company', '2026-01-28', -9_000],
        ['Energy Company', '2026-02-27', -9_000],
        ['ENERGY  company', '2026-03-30', -9_500],
        ['Energy Company', '2026-04-28', -9_200],
        ['Corner Bakery', '2026-04-29', -450],
    ]);

    expect($found)->toHaveCount(1)
        ->and($found[0]->name)->toBe('Energy Company')
        ->and($found[0]->key)->toBe('energy company')
        ->and($found[0]->interval)->toBe(Interval::Monthly)
        ->and($found[0]->cents)->toBe(-9_100)
        ->and($found[0]->occurrences)->toBe(4)
        ->and($found[0]->first->toDateString())->toBe('2026-01-28')
        ->and($found[0]->last->toDateString())->toBe('2026-04-28')
        ->and($found[0]->expectedNext->toDateString())->toBe('2026-05-28')
        ->and($found[0]->lastId)->toBe(4);
});

test('every interval is told apart', function (array $dates, Interval $interval, string $next) {
    $found = detect(array_map(fn (string $date): array => ['Some Company', $date, -2_500], $dates));

    expect($found)->toHaveCount(1)
        ->and($found[0]->interval)->toBe($interval)
        ->and($found[0]->expectedNext->toDateString())->toBe($next);
})->with([
    'every four weeks' => [['2026-01-02', '2026-01-30', '2026-02-27', '2026-03-27'], Interval::FourWeeks, '2026-04-24'],
    'monthly, on the first' => [['2026-02-01', '2026-03-01', '2026-04-01'], Interval::Monthly, '2026-05-01'],
    'monthly, on the last day' => [['2026-01-31', '2026-02-28', '2026-03-31'], Interval::Monthly, '2026-04-30'],
    'every two months' => [['2026-01-15', '2026-03-16', '2026-05-15'], Interval::TwoMonths, '2026-07-15'],
    'yearly, twice is enough' => [['2025-03-10', '2026-03-11'], Interval::Yearly, '2027-03-11'],
]);

test('income that repeats is found too', function () {
    $found = detect([
        ['Employer Ltd', '2026-01-23', 250_000],
        ['Employer Ltd', '2026-02-20', 250_000],
        ['Employer Ltd', '2026-03-20', 251_000],
    ]);

    expect($found)->toHaveCount(1)
        ->and($found[0]->cents)->toBe(250_000)
        ->and($found[0]->interval)->toBe(Interval::FourWeeks);
});

test('what does not repeat steadily is not recurring', function (array $rows) {
    expect(detect($rows))->toBe([]);
})->with([
    'only twice a month apart' => [[['Gym', '2026-01-05', -3_000], ['Gym', '2026-02-05', -3_000]]],
    'a shop, any day' => [[
        ['Supermarket', '2026-01-03', -4_000], ['Supermarket', '2026-01-09', -4_100],
        ['Supermarket', '2026-01-20', -3_900], ['Supermarket', '2026-02-02', -4_050],
    ]],
    'same name, very different amounts' => [[
        ['Web Shop', '2026-01-10', -1_000], ['Web Shop', '2026-02-10', -5_000], ['Web Shop', '2026-03-10', -20_000],
    ]],
    'no name' => [[['', '2026-01-10', -1_000], [' ', '2026-02-10', -1_000], ['', '2026-03-10', -1_000]]],
    'a refund is not part of a bill' => [[
        ['Gym', '2026-01-05', -3_000], ['Gym', '2026-02-05', 3_000], ['Gym', '2026-03-05', -3_000],
    ]],
    'nothing at all' => [[]],
]);

test('two subscriptions at one company are two series', function () {
    $found = detect([
        ['Insurer', '2026-01-02', -1_500], ['Insurer', '2026-01-02', -12_000],
        ['Insurer', '2026-02-02', -1_500], ['Insurer', '2026-02-02', -12_000],
        ['Insurer', '2026-03-02', -1_500], ['Insurer', '2026-03-02', -12_000],
    ]);

    expect(array_map(fn (Series $series): int => $series->cents, $found))->toBe([-12_000, -1_500]);
});

test('only the latest unbroken run counts', function () {
    $found = detect([
        ['Magazine', '2025-01-10', -900],
        ['Magazine', '2025-06-20', -900],
        ['Magazine', '2026-01-10', -900],
        ['Magazine', '2026-02-10', -900],
        ['Magazine', '2026-03-10', -900],
    ]);

    expect($found)->toHaveCount(1)
        ->and($found[0]->occurrences)->toBe(3)
        ->and($found[0]->first->toDateString())->toBe('2026-01-10');
});

test('a big price change replaces the old series instead of leaving it as stopped', function () {
    $found = detect([
        ['Streaming', '2026-01-05', -800], ['Streaming', '2026-02-05', -800], ['Streaming', '2026-03-05', -800],
        ['Streaming', '2026-04-05', -1_400], ['Streaming', '2026-05-05', -1_400], ['Streaming', '2026-06-05', -1_400],
    ]);

    expect($found)->toHaveCount(1)
        ->and($found[0]->cents)->toBe(-1_400);
});

test('a payment that stopped stays listed for three intervals, then goes', function (string $today, int $count) {
    $found = detect([
        ['Gym', '2026-01-05', -3_000], ['Gym', '2026-02-05', -3_000], ['Gym', '2026-03-05', -3_000],
        ['Corner Bakery', $today, -450],
    ]);

    expect($found)->toHaveCount($count);
})->with([
    'three intervals later' => ['2026-06-05', 1],
    'a day more' => ['2026-06-06', 0],
]);

test('the soonest expected comes first', function () {
    $found = detect([
        ['Late In Month', '2026-01-25', -1_000], ['Late In Month', '2026-02-25', -1_000], ['Late In Month', '2026-03-25', -1_000],
        ['Early In Month', '2026-01-03', -1_000], ['Early In Month', '2026-02-03', -1_000], ['Early In Month', '2026-03-03', -1_000],
    ]);

    expect(array_map(fn (Series $series): string => $series->name, $found))->toBe(['Early In Month', 'Late In Month']);
});

test('the amount a month follows the interval', function () {
    expect(Interval::FourWeeks->aMonth(-120_000))->toBe(-130_000)
        ->and(Interval::Monthly->aMonth(-1_999))->toBe(-1_999)
        ->and(Interval::TwoMonths->aMonth(-5_001))->toBe(-2_501)
        ->and(Interval::Yearly->aMonth(12_000))->toBe(1_000)
        ->and(Interval::Yearly->aMonth(-100))->toBe(-8);
});

test('amounts are alike within a fifth, with a euro of slack', function () {
    expect(Detector::alike(-10_000, -12_100))->toBeTrue()
        ->and(Detector::alike(-10_000, -12_101))->toBeFalse()
        ->and(Detector::alike(100, 220))->toBeTrue()
        ->and(Detector::alike(100, 221))->toBeFalse();
});
