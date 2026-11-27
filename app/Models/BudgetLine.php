<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What one budget level allows one category, in cents a month.
 *
 * @property int $id
 * @property int $budget_id
 * @property int $category_id
 * @property int $amount_cents
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['budget_id', 'category_id', 'amount_cents'])]
class BudgetLine extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'budget_id' => 'integer', 'category_id' => 'integer'];
    }

    /** @return BelongsTo<Budget, $this> */
    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
