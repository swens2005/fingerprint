<?php

namespace App\Models;

use App\Categorize\Categorizer;
use Carbon\CarbonImmutable;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;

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
 * @property int|null $category_id
 * @property int|null $rule_id
 * @property string|null $category_source
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Account $account
 * @property-read Import $import
 * @property-read Category|null $category
 * @property-read Rule|null $rule
 */
#[Fillable([
    'account_id', 'import_id', 'booked_on', 'value_date', 'amount_cents',
    'balance_after_cents', 'kind', 'counterparty', 'memo', 'description',
    'fingerprint', 'category_id', 'rule_id', 'category_source',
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
            'category_id' => 'integer',
            'rule_id' => 'integer',
        ];
    }

    /**
     * Booked from $first up to and including $last ("2026-01-31").
     *
     * Written as "before the next day" on purpose: SQLite keeps a date as
     * text, with or without a time, and "2026-01-31 00:00:00" sorts after
     * "2026-01-31".
     *
     * @param  Builder<Transaction>|QueryBuilder  $query
     */
    public static function bookedBetween(Builder|QueryBuilder $query, string $first, string $last): void
    {
        $query
            ->where('booked_on', '>=', $first)
            ->where('booked_on', '<', CarbonImmutable::parse($last, 'UTC')->addDay()->toDateString());
    }

    public function sortedByHand(): bool
    {
        return $this->category_source === Categorizer::BY_HAND;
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

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Rule, $this> */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(Rule::class);
    }
}
