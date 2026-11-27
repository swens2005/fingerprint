<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Import;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Import>
 */
class ImportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'file_name' => 'export.xls',
            'file_hash' => hash('sha256', fake()->unique()->uuid()),
            'first_date' => '2026-01-01',
            'last_date' => '2026-01-31',
            'row_count' => 0,
            'new_count' => 0,
            'duplicate_count' => 0,
        ];
    }
}
