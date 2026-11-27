<?php

namespace App\Recurring;

use App\Models\RecurringPayment;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

/**
 * Works the list of recurring payments out again from all transactions.
 * A payment the owner hid stays hidden.
 */
class RecurringFinder
{
    public function __construct(private readonly Detector $detector) {}

    /**
     * @return int how many were found
     */
    public function refresh(): int
    {
        $payments = [];

        $transactions = Transaction::query()
            ->where('counterparty', '!=', '')
            ->orderBy('booked_on')
            ->orderBy('id')
            ->get(['id', 'counterparty', 'booked_on', 'amount_cents']);

        foreach ($transactions as $transaction) {
            $payments[] = new Payment($transaction->id, $transaction->counterparty, $transaction->booked_on, $transaction->amount_cents);
        }

        $found = $this->detector->detect($payments);

        DB::transaction(function () use ($found): void {
            $hidden = RecurringPayment::query()->where('is_hidden', true)->get()->all();

            RecurringPayment::query()->delete();

            foreach ($found as $series) {
                RecurringPayment::query()->create([
                    'name' => mb_substr($series->name, 0, 255),
                    'name_key' => mb_substr($series->key, 0, 255),
                    'amount_cents' => $series->cents,
                    'interval_kind' => $series->interval,
                    'occurrences' => $series->occurrences,
                    'first_seen' => $series->first->toDateString(),
                    'last_seen' => $series->last->toDateString(),
                    'expected_next' => $series->expectedNext->toDateString(),
                    'last_transaction_id' => $series->lastId,
                    'is_hidden' => self::wasHidden($series, $hidden),
                ]);
            }
        });

        return count($found);
    }

    /**
     * The rows get new ids on every refresh, so a hidden payment is
     * recognized by its name, direction, interval and amount. Each old row
     * hides one new one at most.
     *
     * @param  array<int, RecurringPayment>  $hidden
     */
    private static function wasHidden(Series $series, array &$hidden): bool
    {
        foreach ($hidden as $index => $old) {
            if (
                $old->name_key === mb_substr($series->key, 0, 255)
                && $old->interval_kind === $series->interval
                && ($old->amount_cents < 0) === ($series->cents < 0)
                && Detector::alike($old->amount_cents, $series->cents)
            ) {
                unset($hidden[$index]);

                return true;
            }
        }

        return false;
    }
}
