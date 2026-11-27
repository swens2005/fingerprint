<?php

use App\Import\AbnAmro\XlsReader;
use App\Import\UnreadableExport;
use Tests\Support\BankExportBuilder;

afterEach(fn () => BankExportBuilder::cleanUp());

const GOOD_HEADER = ['accountNumber', 'mutationcode', 'transactiondate', 'valuedate', 'startsaldo', 'endsaldo', 'amount', 'description'];

test('a made-up export is read row by row, with money in cents', function () {
    $path = BankExportBuilder::make(123456789, 100_000)
        ->card('20260105', -1999, 'Corner Bakery')
        ->transfer('20260106', 250_000, 'Employer Ltd', 'Salary')
        ->line('20260107', -10, 'A fee', valueDate: '20260108')
        ->save();

    $rows = (new XlsReader)->read($path);

    expect($rows)->toHaveCount(3)
        ->and($rows[0]->accountNumber)->toBe('123456789')
        ->and($rows[0]->currency)->toBe('EUR')
        ->and($rows[0]->bookedOn->toDateString())->toBe('2026-01-05')
        ->and($rows[0]->amountCents)->toBe(-1999)
        ->and($rows[0]->startBalanceCents)->toBe(100_000)
        ->and($rows[0]->endBalanceCents)->toBe(98_001)
        ->and($rows[1]->amountCents)->toBe(250_000)
        ->and($rows[2]->valueDate->toDateString())->toBe('2026-01-08')
        ->and($rows[2]->endBalanceCents)->toBe(347_991)
        ->and($rows[0]->description)->toStartWith('BEA, Betaalpas');
});

test('amounts that floats cannot hold exactly still come out to the cent', function () {
    $builder = BankExportBuilder::make(startBalanceCents: 0);

    foreach ([10, 20, 30, 115, 1999, 435, 70, 5] as $cents) {
        $builder->line('20260110', -$cents, 'Small payment');
    }

    $rows = (new XlsReader)->read($builder->save());

    expect(array_map(fn ($row) => $row->amountCents, $rows))->toBe([-10, -20, -30, -115, -1999, -435, -70, -5])
        ->and(end($rows)->endBalanceCents)->toBe(-2684);
});

test('an account number written as text is read too', function () {
    $path = BankExportBuilder::make('NL00 TEST 0123 4567 89')->card('20260105', -100, 'Shop')->save();

    expect((new XlsReader)->read($path)[0]->accountNumber)->toBe('NL00TEST0123456789');
});

test('empty rows at the end are ignored', function () {
    $path = BankExportBuilder::raw([
        GOOD_HEADER,
        [123456789, 'EUR', 20260105, 20260105, 10.0, 9.0, -1.0, 'Something'],
        [null, null, null, null, null, null, null, null],
    ]);

    expect((new XlsReader)->read($path))->toHaveCount(1);
});

test('a file that is not a spreadsheet is refused', function () {
    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fingerprint-not-a-sheet.xls';
    file_put_contents($path, 'accountNumber,mutationcode,transactiondate');

    try {
        expect(fn () => (new XlsReader)->read($path))->toThrow(UnreadableExport::class, 'not an Excel');
    } finally {
        unlink($path);
    }
});

test('a spreadsheet with other columns is refused', function () {
    $path = BankExportBuilder::raw([['Date', 'Amount', 'Text'], [20260105, 12.5, 'Something']]);

    expect(fn () => (new XlsReader)->read($path))->toThrow(UnreadableExport::class, 'columns');
});

test('a file with only a header is refused', function () {
    expect(fn () => (new XlsReader)->read(BankExportBuilder::raw([GOOD_HEADER])))
        ->toThrow(UnreadableExport::class, 'no transactions');
});

test('one bad row refuses the whole file and names the row, not its contents', function (array $row, string $message) {
    $path = BankExportBuilder::raw([
        GOOD_HEADER,
        [123456789, 'EUR', 20260105, 20260105, 10.0, 9.0, -1.0, 'A good row'],
        $row,
    ]);

    expect(fn () => (new XlsReader)->read($path))->toThrow(function (UnreadableExport $e) use ($message) {
        expect($e->getMessage())->toContain('Row 3')->toContain($message)
            ->not->toContain('SECRET')->not->toContain('987654321');
    });
})->with([
    'a date that does not exist' => [[987654321, 'EUR', 20260230, 20260105, 9.0, 8.0, -1.0, 'SECRET'], 'a date'],
    'a date as words' => [[987654321, 'EUR', 'yesterday', 20260105, 9.0, 8.0, -1.0, 'SECRET'], 'a date'],
    'an amount as text' => [[987654321, 'EUR', 20260105, 20260105, 9.0, 8.0, 'SECRET', 'SECRET'], 'an amount'],
    'an amount with three decimals' => [[987654321, 'EUR', 20260105, 20260105, 9.0, 8.0, -1.005, 'SECRET'], 'an amount'],
    'balances that do not add up' => [[987654321, 'EUR', 20260105, 20260105, 9.0, 5.0, -1.0, 'SECRET'], 'do not add up'],
    'no description' => [[987654321, 'EUR', 20260105, 20260105, 9.0, 8.0, -1.0, null], 'no description'],
    'no currency' => [[987654321, null, 20260105, 20260105, 9.0, 8.0, -1.0, 'SECRET'], 'no currency'],
    'no account number' => [[null, 'EUR', 20260105, 20260105, 9.0, 8.0, -1.0, 'SECRET'], 'no account number'],
]);
