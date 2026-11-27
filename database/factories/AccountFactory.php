<?php

namespace Database\Factories;

use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    public function definition(): array
    {
        $number = (string) fake()->unique()->numberBetween(100_000_000, 999_999_999);

        return [
            'name' => 'Checking account',
            'kind' => 'checking',
            'masked_number' => Account::maskNumber($number),
            'number_hash' => Account::hashNumber($number),
            'currency' => 'EUR',
        ];
    }
}
