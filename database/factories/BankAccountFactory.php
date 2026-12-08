<?php

namespace Database\Factories;

use App\Models\Bank;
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
            'bank_id' => Bank::factory(),
            'account_name' => fake()->company(),
            'account_number' => fake()->unique()->numerify('##########'),
            'currency' => 'NGN',
        ];
    }

    /**
     * Hold the account at the given bank, in that bank's currency.
     */
    public function atBank(Bank $bank): static
    {
        return $this->state(fn (array $attributes) => [
            'bank_id' => $bank->id,
            'currency' => $bank->currency,
        ]);
    }

    /**
     * Indicate that the bank confirmed the name on the account.
     */
    public function nameVerified(?string $verifiedAccountName = null): static
    {
        return $this->state(fn (array $attributes) => [
            'verified_account_name' => $verifiedAccountName ?? mb_strtoupper($attributes['account_name']),
            'name_verified_at' => now(),
        ]);
    }
}
