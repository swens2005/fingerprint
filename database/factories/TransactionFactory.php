<?php

namespace Database\Factories;

use App\Models\Import;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'import_id' => Import::factory(),
            // The account comes from the import, never from anywhere else.
            'account_id' => fn (array $attributes) => Import::query()->whereKey($attributes['import_id'])->sole()->account_id,
            'booked_on' => '2026-01-15',
            'value_date' => fn (array $attributes) => $attributes['booked_on'],
            'amount_cents' => -1250,
            'balance_after_cents' => 100_000,
            'kind' => 'BEA',
            'counterparty' => 'Test Shop',
            'memo' => '',
            'description' => 'BEA, Betaalpas                   Test Shop,PAS123',
            'fingerprint' => hash('sha256', fake()->unique()->uuid()),
        ];
    }
}
