<?php

namespace Database\Factories;

use App\Enums\CategoryKind;
use App\Models\Business;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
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
            'name' => ucfirst(fake()->unique()->word()).' '.fake()->word(),
            'kind' => CategoryKind::Expense,
            'archived_at' => null,
        ];
    }

    /**
     * Indicate that money in the category is income.
     */
    public function income(): static
    {
        return $this->state(fn (array $attributes) => [
            'kind' => CategoryKind::Income,
        ]);
    }

    /**
     * Indicate that the category is a transfer between accounts.
     */
    public function transfer(): static
    {
        return $this->state(fn (array $attributes) => [
            'kind' => CategoryKind::Transfer,
        ]);
    }

    /**
     * Indicate that the category has been archived.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'archived_at' => now(),
        ]);
    }
}
