<?php

namespace App\Import;

use App\Categorize\Categorizer;
use App\Import\AbnAmro\DescriptionParser;
use App\Import\AbnAmro\XlsReader;
use App\Models\Account;
use App\Models\Import;
use App\Models\Transaction;
use App\Recurring\RecurringFinder;
use Illuminate\Support\Facades\DB;

/**
 * Puts a bank export into the database: all of it or none of it, and never
 * the same transaction twice.
 */
class Importer
{
    public function __construct(
        private readonly XlsReader $reader,
        private readonly DescriptionParser $parser,
        private readonly Categorizer $categorizer,
        private readonly RecurringFinder $recurring,
    ) {}

    /**
     * @throws UnreadableExport
     */
    public function import(string $path, string $fileName): ImportResult
    {
        $fileHash = (string) hash_file('sha256', $path);

        $before = Import::query()->where('file_hash', $fileHash)->first();

        if ($before !== null) {
            return new ImportResult($before, alreadyImported: true);
        }

        return $this->importRows($this->reader->read($path), $fileName, $fileHash);
    }

    /**
     * The way in for lines that were never a file: the public demo's
     * made-up household. $fileHash stands in for the file's hash, so the
     * same set is not stored twice.
     *
     * @param  non-empty-list<BankRow>  $rows
     *
     * @throws UnreadableExport
     */
    public function importRows(array $rows, string $fileName, string $fileHash): ImportResult
    {
        $before = Import::query()->where('file_hash', $fileHash)->first();

        if ($before !== null) {
            return new ImportResult($before, alreadyImported: true);
        }

        if (count(array_unique(array_map(fn (BankRow $row): string => $row->accountNumber, $rows))) > 1) {
            throw UnreadableExport::severalAccounts();
        }

        $import = DB::transaction(fn (): Import => $this->store($rows, $fileName, $fileHash));

        // New transactions are sorted by the rules straight away.
        $this->categorizer->apply(Transaction::query()->where('import_id', $import->id));

        // New transactions can start, continue or end a recurring payment.
        $this->recurring->refresh();

        return new ImportResult($import, alreadyImported: false);
    }

    /**
     * @param  non-empty-list<BankRow>  $rows
     */
    private function store(array $rows, string $fileName, string $fileHash): Import
    {
        $first = $rows[0];

        $account = Account::query()->firstOrCreate(
            ['number_hash' => Account::hashNumber($first->accountNumber)],
            [
                'name' => 'Checking account',
                'kind' => 'checking',
                'masked_number' => Account::maskNumber($first->accountNumber),
                'currency' => $first->currency,
            ],
        );

        $dates = array_map(fn (BankRow $row): string => $row->bookedOn->toDateString(), $rows);
        $firstDate = min($dates);
        $lastDate = max($dates);

        $import = Import::query()->create([
            'account_id' => $account->id,
            'file_name' => mb_substr($fileName, 0, 255),
            'file_hash' => $fileHash,
            'first_date' => $firstDate,
            'last_date' => $lastDate,
            'row_count' => count($rows),
            'new_count' => 0,
            'duplicate_count' => 0,
        ]);

        $existing = Transaction::query()->where('account_id', $account->id);
        Transaction::bookedBetween($existing, $firstDate, $lastDate);

        /** @var array<string, int> $known */
        $known = $existing->pluck('fingerprint')->flip()->all();

        $now = now();
        $seen = [];
        $fresh = [];

        foreach ($rows as $row) {
            $base = self::baseFingerprint($row);
            $occurrence = $seen[$base] = ($seen[$base] ?? 0) + 1;
            $fingerprint = hash('sha256', $base.'#'.$occurrence);

            if (isset($known[$fingerprint])) {
                continue;
            }

            $parsed = $this->parser->parse($row->description);

            $fresh[] = [
                'account_id' => $account->id,
                'import_id' => $import->id,
                'booked_on' => $row->bookedOn->toDateString(),
                'value_date' => $row->valueDate->toDateString(),
                'amount_cents' => $row->amountCents,
                'balance_after_cents' => $row->endBalanceCents,
                'kind' => mb_substr($parsed->kind, 0, 80),
                'counterparty' => mb_substr($parsed->counterparty, 0, 255),
                'memo' => mb_substr($parsed->memo, 0, 500),
                'description' => $row->description,
                'fingerprint' => $fingerprint,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($fresh, 200) as $chunk) {
            Transaction::query()->insert($chunk);
        }

        $import->update([
            'new_count' => count($fresh),
            'duplicate_count' => count($rows) - count($fresh),
        ]);

        return $import;
    }

    /**
     * Everything the bank says about a line. The balances are part of it:
     * two equal payments on one day have different balances, so they stay
     * two transactions. Lines that are equal in every cell are told apart
     * by counting them (see the caller), which gives the same answer when
     * an overlapping file is imported later.
     */
    private static function baseFingerprint(BankRow $row): string
    {
        return hash('sha256', implode('|', [
            $row->accountNumber,
            $row->currency,
            $row->bookedOn->toDateString(),
            $row->valueDate->toDateString(),
            $row->startBalanceCents,
            $row->endBalanceCents,
            $row->amountCents,
            $row->description,
        ]));
    }
}
