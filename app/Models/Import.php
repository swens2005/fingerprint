<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ImportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One imported file: what it covered and what it added.
 *
 * @property int $id
 * @property int $account_id
 * @property string $file_name
 * @property string $file_hash
 * @property CarbonImmutable $first_date
 * @property CarbonImmutable $last_date
 * @property int $row_count
 * @property int $new_count
 * @property int $duplicate_count
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Account $account
 */
#[Fillable(['account_id', 'file_name', 'file_hash', 'first_date', 'last_date', 'row_count', 'new_count', 'duplicate_count'])]
class Import extends Model
{
    /** @use HasFactory<ImportFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'first_date' => 'immutable_date',
            'last_date' => 'immutable_date',
            'row_count' => 'integer',
            'new_count' => 'integer',
            'duplicate_count' => 'integer',
        ];
    }

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** @return HasMany<Transaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
