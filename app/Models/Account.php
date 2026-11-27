<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A bank account. The app keeps a masked number and a hash, never the
 * number itself.
 *
 * @property int $id
 * @property string $name
 * @property string $kind
 * @property string $masked_number
 * @property string $number_hash
 * @property string $currency
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'kind', 'masked_number', 'number_hash', 'currency'])]
class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use HasFactory;

    public static function hashNumber(string $number): string
    {
        return hash('sha256', 'account:'.$number);
    }

    /** "•••• 6789": enough to tell accounts apart, useless to anyone else. */
    public static function maskNumber(string $number): string
    {
        return '•••• '.substr($number, -4);
    }

    /** @return HasMany<Transaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** @return HasMany<Import, $this> */
    public function imports(): HasMany
    {
        return $this->hasMany(Import::class);
    }
}
