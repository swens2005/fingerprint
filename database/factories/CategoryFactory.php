<?php

namespace Database\Factories;

use App\Categorize\Group;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Category '.fake()->unique()->numberBetween(1, 1_000_000),
            'group' => Group::Extras,
            'position' => fake()->numberBetween(1, 1000),
            'is_one_off' => false,
        ];
    }
}
