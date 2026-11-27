<?php

use App\Support\Money\Money;

test('amounts are parsed the way people type them', function (string $input, int $cents) {
    expect(Money::parse($input))->toBe($cents);
})->with([
    'whole euros' => ['1250', 125000],
    'one decimal' => ['1250.5', 125050],
    'dutch' => ['1.250,50', 125050],
    'english' => ['1,250.50', 125050],
    'euro sign and space' => ['€ 99', 9900],
    'euro sign, no space' => ['€99,95', 9995],
    'dutch decimals' => ['99,95', 9995],
    'thousands only, dot' => ['1.250', 125000],
    'thousands only, comma' => ['1,250', 125000],
    'millions' => ['1.250.000', 125000000],
    'cents only' => ['0,05', 5],
    'zero' => ['0', 0],
    'space as thousands' => ['1 250', 125000],
    'surrounding space' => ['  85 ', 8500],
]);

test('anything else is refused', function (string $input) {
    expect(Money::parse($input))->toBeNull();
})->with([
    'empty' => [''],
    'only a sign' => ['€'],
    'negative' => ['-5'],
    'three decimals' => ['12.345.6'],
    'same separator twice' => ['1,250,50'],
    'bad groups' => ['12.34.567'],
    'four decimals' => ['1.2345'],
    'trailing separator' => ['5.'],
    'letters' => ['twelve'],
    'exponent' => ['1e5'],
    'too large' => ['99999999999'],
]);

test('cents are formatted for display and for inputs', function () {
    expect(Money::format(123456))->toBe('€1,234.56')
        ->and(Money::format(5))->toBe('€0.05')
        ->and(Money::format(0))->toBe('€0.00')
        ->and(Money::format(-1250))->toBe('−€12.50')
        ->and(Money::format(123456789000))->toBe('€1,234,567,890.00')
        ->and(Money::toInput(125000))->toBe('1250')
        ->and(Money::toInput(125050))->toBe('1250.50')
        ->and(Money::toInput(5))->toBe('0.05');
});

test('a spreadsheet number becomes cents exactly', function (int|float $amount, int $cents) {
    expect(Money::fromDecimal($amount))->toBe($cents);
})->with([
    'the classic float trap' => [0.1 + 0.2, 30],
    'a float that sits just under' => [19.99, 1999],
    'another one' => [1.15, 115],
    'negative' => [-4.35, -435],
    'whole, as an integer cell' => [12, 1200],
    'zero' => [0.0, 0],
    'large' => [123456.78, 12345678],
]);

test('a number that is not whole cents is refused', function (float $amount) {
    expect(fn () => Money::fromDecimal($amount))->toThrow(InvalidArgumentException::class);
})->with([
    'three decimals' => [1.005],
    'a tenth of a cent' => [-0.001],
    'infinity' => [INF],
    'not a number' => [NAN],
]);

test('division rounds half away from zero', function () {
    expect(Money::divide(100, 3))->toBe(33)
        ->and(Money::divide(200, 3))->toBe(67)
        ->and(Money::divide(5, 2))->toBe(3)
        ->and(Money::divide(-5, 2))->toBe(-3)
        ->and(Money::divide(-100, 3))->toBe(-33)
        ->and(Money::divide(0, 12))->toBe(0)
        ->and(fn () => Money::divide(100, 0))->toThrow(InvalidArgumentException::class);
});
