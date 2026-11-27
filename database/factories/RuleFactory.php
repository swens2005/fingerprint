<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Rule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rule>
 */
class RuleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'match_text' => 'TEXT '.fake()->unique()->numberBetween(1, 1_000_000),
            'position' => fake()->unique()->numberBetween(1, 1_000_000),
        ];
    }
}
