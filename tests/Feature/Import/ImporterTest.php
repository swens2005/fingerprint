<?php

use App\Import\Importer;
use App\Import\UnreadableExport;
use App\Models\Account;
use App\Models\Import;
use App\Models\Transaction;
use Tests\Support\BankExportBuilder;

afterEach(fn () => BankExportBuilder::cleanUp());

function january(): BankExportBuilder
{
    return BankExportBuilder::make(123456789, 100_000)
        ->transfer('20260102', 250_000, 'Employer Ltd', 'Salary week 1')
        ->card('20260103', -1250, 'Corner Bakery')
        ->ideal('20260104', -4999, 'Bike Shop via Pay', 'Order 1234')
        ->directDebit('20260105', -3500, 'Energy Company', 'Advance January');
}

test('a file becomes an account, an import and its transactions', function () {
    $result = app(Importer::class)->import(january()->save(), 'january.xls');

    $account = Account::sole();
    $import = Import::sole();

    expect($result->alreadyImported)->toBeFalse()
        ->and($result->summary())->toBe('Imported 4 transactions.')
        ->and($account->masked_number)->toBe('•••• 6789')
        ->and($account->number_hash)->toBe(Account::hashNumber('123456789'))
        ->and($account->currency)->toBe('EUR')
        ->and($import->file_name)->toBe('january.xls')
        ->and($import->first_date->toDateString())->toBe('2026-01-02')
        ->and($import->last_date->toDateString())->toBe('2026-01-05')
        ->and([$import->row_count, $import->new_count, $import->duplicate_count])->toBe([4, 4, 0]);

    $bakery = Transaction::query()->where('counterparty', 'Corner Bakery')->sole();

    expect($bakery->amount_cents)->toBe(-1250)
        ->and($bakery->balance_after_cents)->toBe(348_750)
        ->and($bakery->kind)->toBe('BEA')
        ->and($bakery->memo)->toBe('TESTSTAD')
        ->and($bakery->booked_on->toDateString())->toBe('2026-01-03')
        ->and($bakery->import_id)->toBe($import->id)
        ->and(Transaction::query()->pluck('kind', 'counterparty')->all())->toBe([
            'Employer Ltd' => 'SEPA Overboeking',
            'Corner Bakery' => 'BEA',
            'Bike Shop via Pay' => 'iDEAL',
            'Energy Company' => 'SEPA Incasso algemeen doorlopend',
        ]);
});

test('the account number itself is stored nowhere but in the bank\'s own text', function () {
    app(Importer::class)->import(january()->save(), 'january.xls');

    expect(json_encode(Account::sole()->getAttributes()))->not->toContain('123456789')
        ->and(json_encode(Import::sole()->getAttributes()))->not->toContain('123456789');
});

test('the very same file a second time changes nothing', function () {
    $path = january()->save();

    app(Importer::class)->import($path, 'january.xls');
    $result = app(Importer::class)->import($path, 'january-again.xls');

    expect($result->alreadyImported)->toBeTrue()
        ->and($result->summary())->toContain('already imported')
        ->and(Import::count())->toBe(1)
        ->and(Transaction::count())->toBe(4);
});

test('an overlapping file adds only what is new', function () {
    app(Importer::class)->import(january()->save(), 'first.xls');

    // The same four lines again, then two more.
    $second = january()
        ->card('20260106', -899, 'Corner Bakery')
        ->card('20260107', -2100, 'Supermarket Test')
        ->save();

    $result = app(Importer::class)->import($second, 'second.xls');

    expect($result->summary())->toBe('Imported 2 new transactions. Skipped 4 that were already here.')
        ->and(Transaction::count())->toBe(6)
        ->and(Account::count())->toBe(1)
        ->and(Import::count())->toBe(2)
        ->and([$result->import->row_count, $result->import->new_count, $result->import->duplicate_count])->toBe([6, 2, 4]);
});

test('a file with nothing new says so', function () {
    app(Importer::class)->import(january()->save(), 'first.xls');

    // Same lines, other bytes: a new download of the same period.
    $result = app(Importer::class)->import(january()->downloadedAgain()->save(), 'second.xls');

    expect($result->alreadyImported)->toBeFalse()
        ->and($result->summary())->toBe('Nothing new: all 4 transactions were already here.')
        ->and(Transaction::count())->toBe(4);
});

test('two equal payments on one day stay two transactions', function () {
    $twice = fn () => BankExportBuilder::make(123456789, 10_000)->downloadedAgain()
        ->card('20260110', -350, 'Coffee Bar')
        ->card('20260110', -350, 'Coffee Bar')
        ->save();

    app(Importer::class)->import($twice(), 'a.xls');

    expect(Transaction::count())->toBe(2);

    app(Importer::class)->import($twice(), 'b.xls');

    expect(Transaction::count())->toBe(2);
});

test('lines that are equal in every cell are counted, not merged', function () {
    // A zero amount leaves the balance alone, so nothing tells these apart.
    $file = fn (int $times) => BankExportBuilder::raw([
        ['accountNumber', 'mutationcode', 'transactiondate', 'valuedate', 'startsaldo', 'endsaldo', 'amount', 'description'],
        ...array_fill(0, $times, [123456789, 'EUR', 20260110, 20260110, 50.0, 50.0, 0.0, 'Notice']),
    ]);

    app(Importer::class)->import($file(2), 'a.xls');
    expect(Transaction::count())->toBe(2);

    app(Importer::class)->import($file(3), 'b.xls');
    expect(Transaction::count())->toBe(3);
});

test('a second account gets its own record', function () {
    app(Importer::class)->import(january()->save(), 'one.xls');
    app(Importer::class)->import(BankExportBuilder::make(987654321)->card('20260103', -1250, 'Corner Bakery')->save(), 'two.xls');

    expect(Account::count())->toBe(2)->and(Transaction::count())->toBe(5);
});

test('a file with two accounts is refused', function () {
    $path = BankExportBuilder::raw([
        ['accountNumber', 'mutationcode', 'transactiondate', 'valuedate', 'startsaldo', 'endsaldo', 'amount', 'description'],
        [123456789, 'EUR', 20260110, 20260110, 50.0, 49.0, -1.0, 'One'],
        [987654321, 'EUR', 20260110, 20260110, 50.0, 49.0, -1.0, 'Two'],
    ]);

    expect(fn () => app(Importer::class)->import($path, 'two.xls'))->toThrow(UnreadableExport::class, 'more than one account');
    expect(Account::count())->toBe(0);
});

test('a refused file leaves nothing behind', function () {
    $path = BankExportBuilder::raw([
        ['accountNumber', 'mutationcode', 'transactiondate', 'valuedate', 'startsaldo', 'endsaldo', 'amount', 'description'],
        [123456789, 'EUR', 20260110, 20260110, 50.0, 49.0, -1.0, 'Fine'],
        [123456789, 'EUR', 20261340, 20260110, 49.0, 48.0, -1.0, 'Bad date'],
    ]);

    expect(fn () => app(Importer::class)->import($path, 'bad.xls'))->toThrow(UnreadableExport::class);
    expect([Account::count(), Import::count(), Transaction::count()])->toBe([0, 0, 0]);
});

test('the command imports a file and prints counts only', function () {
    $path = january()->save();

    $this->artisan('fingerprint:import', ['path' => $path])
        ->expectsOutput('Imported 4 transactions.')
        ->doesntExpectOutputToContain('Bakery')
        ->assertSuccessful();

    $this->artisan('fingerprint:import', ['path' => $path])
        ->expectsOutputToContain('already imported')
        ->assertSuccessful();
});

test('the command refuses a missing or unreadable file', function () {
    $this->artisan('fingerprint:import', ['path' => 'C:\\nowhere\\file.xls'])->assertFailed();

    $this->artisan('fingerprint:import', ['path' => BankExportBuilder::raw([['Date', 'Amount']])])
        ->expectsOutputToContain('columns')
        ->assertFailed();
});
