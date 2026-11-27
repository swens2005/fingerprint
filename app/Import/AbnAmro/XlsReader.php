<?php

namespace App\Import\AbnAmro;

use App\Import\BankRow;
use App\Import\UnreadableExport;
use App\Support\Money\Money;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Reader\Xls;
use Throwable;

/**
 * Reads ABN AMRO's "XLS" download: one sheet, a header row, then one row
 * per booked line. Dates are numbers like 20260131, the account number is a
 * number too, and amounts are decimal numbers.
 *
 * A file is read completely or not at all: one bad row refuses the file.
 */
class XlsReader
{
    public const array COLUMNS = [
        'accountNumber', 'mutationcode', 'transactiondate', 'valuedate',
        'startsaldo', 'endsaldo', 'amount', 'description',
    ];

    public const int MAX_ROWS = 50_000;

    /**
     * @return non-empty-list<BankRow>
     */
    public function read(string $path): array
    {
        $cells = $this->cells($path);

        $header = array_map(fn (mixed $cell): string => is_scalar($cell) ? trim((string) $cell) : '', array_shift($cells) ?? []);

        if (array_slice($header, 0, count(self::COLUMNS)) !== self::COLUMNS) {
            throw UnreadableExport::wrongColumns();
        }

        // Spreadsheets often end in empty rows.
        $cells = array_values(array_filter($cells, fn (array $row): bool => array_filter($row, fn (mixed $cell): bool => $cell !== null && $cell !== '') !== []));

        if ($cells === []) {
            throw UnreadableExport::noRows();
        }

        if (count($cells) > self::MAX_ROWS) {
            throw UnreadableExport::tooManyRows(self::MAX_ROWS);
        }

        $rows = [];

        foreach ($cells as $index => $row) {
            // Row 1 is the header, so the first transaction is on row 2.
            $rows[] = $this->row($index + 2, array_combine(self::COLUMNS, array_slice(array_pad($row, count(self::COLUMNS), null), 0, count(self::COLUMNS))));
        }

        return $rows;
    }

    /**
     * @return list<array<int, mixed>>
     */
    private function cells(string $path): array
    {
        $reader = new Xls;

        try {
            if (! $reader->canRead($path)) {
                throw UnreadableExport::notASpreadsheet();
            }

            // Values only: no styles, no formulas worked out, first sheet.
            $reader->setReadDataOnly(true);
            $sheet = $reader->load($path)->getSheet(0);

            /** @var list<array<int, mixed>> $cells */
            $cells = array_values($sheet->toArray(null, false, false, false));

            return $cells;
        } catch (UnreadableExport $e) {
            throw $e;
        } catch (Throwable) {
            throw UnreadableExport::notASpreadsheet();
        }
    }

    /**
     * @param  array<string, mixed>  $cells
     */
    private function row(int $number, array $cells): BankRow
    {
        $description = $cells['description'];
        $currency = $cells['mutationcode'];

        if (! is_string($description) || trim($description) === '') {
            throw UnreadableExport::badRow($number, 'no description');
        }

        if (! is_string($currency) || preg_match('/^[A-Z]{3}$/', trim($currency)) !== 1) {
            throw UnreadableExport::badRow($number, 'no currency');
        }

        $start = $this->cents($number, $cells['startsaldo'], 'a balance that is not an amount');
        $end = $this->cents($number, $cells['endsaldo'], 'a balance that is not an amount');
        $amount = $this->cents($number, $cells['amount'], 'an amount that is not a number');

        if ($start + $amount !== $end) {
            throw UnreadableExport::badRow($number, 'balances that do not add up');
        }

        return new BankRow(
            accountNumber: $this->accountNumber($number, $cells['accountNumber']),
            currency: trim($currency),
            bookedOn: $this->date($number, $cells['transactiondate']),
            valueDate: $this->date($number, $cells['valuedate']),
            startBalanceCents: $start,
            endBalanceCents: $end,
            amountCents: $amount,
            description: $description,
        );
    }

    private function cents(int $row, mixed $cell, string $problem): int
    {
        if (! is_int($cell) && ! is_float($cell)) {
            throw UnreadableExport::badRow($row, $problem);
        }

        try {
            return Money::fromDecimal($cell);
        } catch (InvalidArgumentException) {
            throw UnreadableExport::badRow($row, $problem);
        }
    }

    private function date(int $row, mixed $cell): CarbonImmutable
    {
        $digits = is_int($cell) || is_float($cell) ? (string) (int) $cell : (is_string($cell) ? trim($cell) : '');

        if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $digits, $part) !== 1
            || ! checkdate((int) $part[2], (int) $part[3], (int) $part[1])) {
            throw UnreadableExport::badRow($row, 'a date that is not a date');
        }

        return CarbonImmutable::create((int) $part[1], (int) $part[2], (int) $part[3], 0, 0, 0, 'UTC') ?? throw UnreadableExport::badRow($row, 'a date that is not a date');
    }

    private function accountNumber(int $row, mixed $cell): string
    {
        $number = is_int($cell) || is_float($cell)
            ? number_format((float) $cell, 0, '', '')
            : (is_string($cell) ? strtoupper((string) preg_replace('/\s+/', '', $cell)) : '');

        if (preg_match('/^[A-Z0-9]{5,34}$/', $number) !== 1) {
            throw UnreadableExport::badRow($row, 'no account number');
        }

        return $number;
    }
}
