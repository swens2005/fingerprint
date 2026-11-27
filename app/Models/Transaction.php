<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One booked line. Money out is negative.
 *
 * @property int $id
 * @property int $account_id
 * @property int $import_id
 * @property CarbonImmutable $booked_on
 * @property CarbonImmutable $value_date
 * @property int $amount_cents
 * @property int $balance_after_cents
 * @property string $kind
 * @property string $counterparty
 * @property string $memo
 * @property string $description
 * @property string $fingerprint
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Account $account
 * @property-read Import $import
 */
#[Fillable([
    'account_id', 'import_id', 'booked_on', 'value_date', 'amount_cents',
    'balance_after_cents', 'kind', 'counterparty', 'memo', 'description',
    'fingerprint',
])]
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'booked_on' => 'immutable_date',
            'value_date' => 'immutable_date',
            'amount_cents' => 'integer',
            'balance_after_cents' => 'integer',
        ];
    }

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return BelongsTo<Import, $this> */
    public function import(): BelongsTo
    {
        return $this->belongsTo(Import::class);
    }
}
