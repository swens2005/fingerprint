<?php

use App\Models\Import;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\BankExportBuilder;

afterEach(fn () => BankExportBuilder::cleanUp());

function upload(string $path, string $name = 'export.xls'): UploadedFile
{
    return new UploadedFile($path, $name, 'application/vnd.ms-excel', null, true);
}

function exportFile(): string
{
    return BankExportBuilder::make(123456789, 100_000)
        ->transfer('20260102', 250_000, 'Employer Ltd', 'Salary week 1')
        ->card('20260103', -1250, 'Corner Bakery')
        ->save();
}

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('the import page lists imported files, newest first', function () {
    Import::factory()->create(['file_name' => 'older.xls', 'new_count' => 10, 'duplicate_count' => 2]);
    Import::factory()->create(['file_name' => 'newer.xls']);

    $this->get(route('imports.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('imports/index')
            ->has('imports', 2)
            ->where('imports.0.fileName', 'newer.xls')
            ->where('imports.1.new', 10)
            ->where('imports.1.duplicates', 2)
            ->where('imports.1.account', fn (string $account) => str_starts_with($account, 'Checking account ••••'))
            ->where('imports.1.period', '1 Jan 2026 to 31 Jan 2026'));
});

test('uploading an export imports it and says what happened', function () {
    $this->post(route('imports.store'), ['file' => upload(exportFile(), 'my-bank.xls')])
        ->assertRedirect(route('imports.index'))
        ->assertInertiaFlash('toast.type', 'success')
        ->assertInertiaFlash('toast.message', 'Imported 2 transactions.');

    expect(Import::sole()->file_name)->toBe('my-bank.xls')
        ->and(Transaction::count())->toBe(2);
});

test('uploading the same file again is reported, not repeated', function () {
    $path = exportFile();

    $this->post(route('imports.store'), ['file' => upload($path)]);
    $this->post(route('imports.store'), ['file' => upload($path)])
        ->assertRedirect(route('imports.index'))
        ->assertInertiaFlash('toast.type', 'info');

    expect(Transaction::count())->toBe(2);
});

test('the uploaded file is not kept', function () {
    $this->post(route('imports.store'), ['file' => upload(exportFile())]);

    expect(Storage::disk('local')->allFiles())->toBe([]);
});

test('a file that is not a bank export gives an error on the field', function () {
    $this->from(route('imports.index'))
        ->post(route('imports.store'), ['file' => upload(BankExportBuilder::raw([['Date', 'Amount']]))])
        ->assertRedirect(route('imports.index'))
        ->assertSessionHasErrors(['file' => 'This file does not have the columns of an ABN AMRO export.']);

    expect(Import::count())->toBe(0);
});

test('the upload is validated before it is read', function (callable $file, string $message) {
    $this->from(route('imports.index'))
        ->post(route('imports.store'), ['file' => $file()])
        ->assertSessionHasErrors(['file' => $message]);
})->with([
    'nothing chosen' => [fn () => null, 'Choose a file to import.'],
    'another kind of file' => [fn () => UploadedFile::fake()->create('statement.pdf', 20), 'Choose the XLS file from your bank (a name ending in .xls).'],
    'a newer Excel file' => [fn () => UploadedFile::fake()->create('export.xlsx', 20), 'Choose the XLS file from your bank (a name ending in .xls).'],
    'too large' => [fn () => UploadedFile::fake()->create('export.xls', 10_241), 'This file is larger than 10 MB. Export a shorter period.'],
    'text renamed to xls' => [fn () => UploadedFile::fake()->createWithContent('export.xls', 'not a spreadsheet'), 'This is not an Excel 97-2003 (.xls) file. Download the export from your bank again as XLS.'],
]);

test('guests cannot upload', function () {
    auth()->logout();

    $this->post(route('imports.store'), ['file' => upload(exportFile())])->assertRedirect(route('login'));

    expect(Import::count())->toBe(0);
});
