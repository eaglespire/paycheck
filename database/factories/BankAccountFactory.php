<?php

namespace Database\Factories;

use App\Models\BankAccount;
use App\Models\Business;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankAccount>
 */
class BankAccountFactory extends Factory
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
            'bank' => fake()->randomElement(array_keys(config()->array('banks'))),
            'account_name' => fake()->company(),
            'account_number' => fake()->unique()->numerify('##########'),
            'currency' => 'NGN',
        ];
    }

    /**
     * Use the given bank from config/banks.php.
     */
    public function atBank(string $bank): static
    {
        return $this->state(fn (array $attributes) => [
            'bank' => $bank,
        ]);
    }
}
