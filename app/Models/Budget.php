<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One level of spending: a monthly amount per category.
 *
 * @property int $id
 * @property string $name
 * @property int $position
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'position'])]
class Budget extends Model
{
    /** Three levels, from careful to generous. The amounts are the owner's. */
    public const array LEVELS = ['Conservative', 'Normal', 'Extravagant'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    /**
     * The three levels, made on first use.
     *
     * @return Collection<int, Budget>
     */
    public static function levels(): Collection
    {
        foreach (self::LEVELS as $index => $name) {
            self::query()->firstOrCreate(['name' => $name], ['position' => $index + 1]);
        }

        return self::query()->whereIn('name', self::LEVELS)->orderBy('position')->get();
    }

    /** @return HasMany<BudgetLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(BudgetLine::class);
    }
}
