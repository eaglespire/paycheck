<?php

namespace Database\Factories;

use App\Enums\TransactionDirection;
use App\Models\Business;
use App\Models\Category;
use App\Models\CategoryRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CategoryRule>
 */
class CategoryRuleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'category_id' => fn (array $attributes) => Category::factory()->create(['business_id' => $attributes['business_id']]),
            'direction' => TransactionDirection::Debit,
            'phrase' => strtoupper(fake()->unique()->word()),
            'created_by' => null,
        ];
    }
}
