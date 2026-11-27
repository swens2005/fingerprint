<?php

namespace App\Models;

use App\Recurring\Interval;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A payment that comes back. Worked out from the transactions; only
 * "is_hidden" is set by the owner.
 *
 * @property int $id
 * @property string $name
 * @property string $name_key
 * @property int $amount_cents
 * @property Interval $interval_kind
 * @property int $occurrences
 * @property CarbonImmutable $first_seen
 * @property CarbonImmutable $last_seen
 * @property CarbonImmutable $expected_next
 * @property int|null $last_transaction_id
 * @property bool $is_hidden
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Transaction|null $lastTransaction
 */
#[Table('recurring')]
#[Fillable([
    'name', 'name_key', 'amount_cents', 'interval_kind', 'occurrences',
    'first_seen', 'last_seen', 'expected_next', 'last_transaction_id', 'is_hidden',
])]
class RecurringPayment extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'interval_kind' => Interval::class,
            'occurrences' => 'integer',
            'first_seen' => 'immutable_date',
            'last_seen' => 'immutable_date',
            'expected_next' => 'immutable_date',
            'last_transaction_id' => 'integer',
            'is_hidden' => 'boolean',
        ];
    }

    /**
     * What it comes to a month, in signed cents.
     */
    public function aMonth(): int
    {
        return $this->interval_kind->aMonth($this->amount_cents);
    }

    /**
     * More than one interval past the day it was expected.
     */
    public function stoppedOrLate(CarbonImmutable $asOf): bool
    {
        return $asOf->gt($this->interval_kind->next($this->expected_next));
    }

    /** @return BelongsTo<Transaction, $this> */
    public function lastTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'last_transaction_id');
    }
}
