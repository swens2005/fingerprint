<?php

namespace Tests\Support;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;

/**
 * Builds a made-up bank export in the real layout: an old-style .xls with
 * the bank's eight columns, numeric dates like 20260131, a numeric account
 * number and running balances. Every name, number and amount is invented;
 * real exports never enter the repo (ADR 0001).
 *
 * The descriptions come in the bank's three layouts, in fixed-width lines
 * glued together, as the bank writes them.
 */
class BankExportBuilder
{
    private const int LINE = 33;

    /** @var list<array{date: string, valueDate: string, cents: int, description: string}> */
    private array $lines = [];

    private ?string $stamp = null;

    /** @var list<string> */
    private static array $files = [];

    public function __construct(
        private int|string $accountNumber = 123456789,
        private int $startBalanceCents = 250_000,
        private string $currency = 'EUR',
    ) {}

    public static function make(int|string $accountNumber = 123456789, int $startBalanceCents = 250_000): self
    {
        return new self($accountNumber, $startBalanceCents);
    }

    /** A line with any description. */
    public function line(string $date, int $cents, string $description, ?string $valueDate = null): self
    {
        $this->lines[] = ['date' => $date, 'valueDate' => $valueDate ?? $date, 'cents' => $cents, 'description' => $description];

        return $this;
    }

    /** Layout 1: slash-separated fields. */
    public function ideal(string $date, int $cents, string $name, string $note): self
    {
        return $this->line($date, $cents, "/TRTP/iDEAL/IBAN/NL00TEST0123456789/BIC/TESTNL2A/NAME/{$name}/REMI/{$note}/EREF/01-02-2026 10:00 0001");
    }

    /** Layout 2: labels in fixed-width lines. */
    public function transfer(string $date, int $cents, string $name, string $note, string $kind = 'SEPA Overboeking'): self
    {
        return $this->line($date, $cents, self::fixed($kind, 'IBAN: NL00TEST0123456789', 'BIC: TESTNL2A', "Naam: {$name}", "Omschrijving: {$note}", 'Kenmerk: 0001'));
    }

    /** Layout 2 again: a direct debit, with a creditor and a mandate. */
    public function directDebit(string $date, int $cents, string $name, string $note): self
    {
        return $this->line($date, $cents, self::fixed('SEPA Incasso algemeen doorlopend', 'Incassant: NL00ZZZ000000000000', "Naam: {$name}", 'Machtiging: M-0001', "Omschrijving: {$note}", 'IBAN: NL00TEST0123456789'));
    }

    /** Layout 3: a card payment in a shop. */
    public function card(string $date, int $cents, string $shop, string $place = 'TESTSTAD', string $kind = 'BEA', string $method = 'Betaalpas'): self
    {
        $when = substr($date, 6, 2).'.'.substr($date, 4, 2).'.'.substr($date, 2, 2).'/12.34';

        return $this->line($date, $cents, self::fixed("{$kind}, {$method}", "{$shop},PAS123", "NR:TEST01, {$when}", $place));
    }

    /**
     * Makes the file's bytes differ without changing a transaction, like a
     * second download of the same period.
     */
    public function downloadedAgain(): self
    {
        $this->stamp = bin2hex(random_bytes(8));

        return $this;
    }

    /**
     * Writes the file and returns its path. Files are removed by cleanUp().
     */
    public function save(?string $name = null): string
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->fromArray(['accountNumber', 'mutationcode', 'transactiondate', 'valuedate', 'startsaldo', 'endsaldo', 'amount', 'description']);

        if ($this->stamp !== null) {
            // Outside the eight columns the reader looks at.
            $sheet->setCellValueExplicit('K1', $this->stamp, DataType::TYPE_STRING);
        }

        $balance = $this->startBalanceCents;

        foreach ($this->lines as $index => $line) {
            $row = $index + 2;
            $start = $balance;
            $balance += $line['cents'];

            // Numbers, as the bank writes them: this is where floats come from.
            $sheet->setCellValueExplicit("A{$row}", $this->accountNumber, is_int($this->accountNumber) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$row}", $this->currency, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$row}", (int) $line['date'], DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("D{$row}", (int) $line['valueDate'], DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("E{$row}", $start / 100, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("F{$row}", $balance / 100, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("G{$row}", $line['cents'] / 100, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("H{$row}", $line['description'], DataType::TYPE_STRING);
        }

        return self::write($book, $name);
    }

    /**
     * A spreadsheet with any cells at all, for files that are wrong.
     *
     * @param  list<list<mixed>>  $rows
     */
    public static function raw(array $rows, ?string $name = null): string
    {
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray($rows, null, 'A1', true);

        return self::write($book, $name);
    }

    public static function cleanUp(): void
    {
        foreach (self::$files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        self::$files = [];
    }

    private static function write(Spreadsheet $book, ?string $name): string
    {
        $folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fingerprint-tests';

        if (! is_dir($folder)) {
            mkdir($folder, 0700, true);
        }

        $path = $folder.DIRECTORY_SEPARATOR.($name ?? 'export-'.bin2hex(random_bytes(6)).'.xls');
        (new Xls($book))->save($path);
        $book->disconnectWorksheets();

        return self::$files[] = $path;
    }

    private static function fixed(string ...$lines): string
    {
        return rtrim(implode('', array_map(fn (string $line): string => str_pad($line, (int) (ceil(max(strlen($line), 1) / self::LINE) * self::LINE)), $lines)));
    }
}
