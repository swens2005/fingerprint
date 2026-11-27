<?php

use App\Reports\Meter;

/**
 * @param  list<int|null>  $amounts
 * @return list<array{name: string, amount: int|null}>
 */
function levels(array $amounts): array
{
    return array_map(
        fn (string $name, ?int $amount): array => ['name' => $name, 'amount' => $amount],
        ['Conservative', 'Normal', 'Extravagant'],
        $amounts,
    );
}

test('no tube without a budget amount', function () {
    expect(Meter::for(5000, levels([null, null, null])))->toBeNull();
});

test('the liquid and the marks share one scale with room at the end', function () {
    $tube = Meter::for(20000, levels([10000, 20000, 40000]));

    // The longest value, 400.00, sits at 100 / 112 of the width.
    expect($tube['marks'])->toBe([
        ['name' => 'Conservative', 'at' => 223],
        ['name' => 'Normal', 'at' => 446],
        ['name' => 'Extravagant', 'at' => 892],
    ]);
    expect($tube['fill'])->toBe(446);
});

test('it names the first budget the spending fits in', function () {
    expect(Meter::for(9000, levels([10000, 20000, 40000]))['says'])->toBe('Within the Conservative budget.');
    expect(Meter::for(10000, levels([10000, 20000, 40000]))['says'])->toBe('Within the Conservative budget.');
    expect(Meter::for(15000, levels([10000, 20000, 40000])))
        ->toMatchArray(['says' => 'Within the Normal budget.', 'over' => false]);
});

test('over every budget is a warning in words, and the liquid sets the scale', function () {
    $tube = Meter::for(50000, levels([10000, null, 40000]));

    expect($tube['over'])->toBeTrue();
    expect($tube['says'])->toBe('Warning: over every budget that is set.');
    expect($tube['fill'])->toBe(892);
    expect($tube['marks'])->toHaveCount(2);
});

test('the label reads the amounts out', function () {
    expect(Meter::for(12345, levels([null, 20000, null]))['label'])
        ->toBe('€123.45 spent a month. Budgets: Normal €200.00.');
});

test('more refunds than purchases leaves the tube empty', function () {
    $tube = Meter::for(-2500, levels([0, 5000, null]));

    expect($tube['fill'])->toBe(0);
    expect($tube['marks'][0]['at'])->toBe(0);
    expect($tube['says'])->toBe('Within the Conservative budget.');
});
