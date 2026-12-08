<?php

namespace Database\Factories;

use App\Enums\TransactionDirection;
use App\Enums\TransactionSource;
use App\Models\BankAccount;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * The business always matches the bank account's business.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bank_account_id' => BankAccount::factory(),
            'business_id' => fn (array $attributes) => BankAccount::withTrashed()->whereKey($attributes['bank_account_id'])->value('business_id'),
            'upload_id' => null,
            'category_id' => null,
            'direction' => TransactionDirection::Credit,
            'amount_kobo' => fake()->numberBetween(1_000_00, 5_000_000_00),
            'balance_after_kobo' => null,
            'transacted_on' => fake()->dateTimeBetween('-3 months'),
            'value_date' => null,
            'narration' => 'TRF FROM '.mb_strtoupper(fake()->name()),
            'reference' => fake()->unique()->numerify('##############'),
            'counterparty_name' => null,
            'source' => TransactionSource::Statement,
        ];
    }

    /**
     * Indicate that money came into the account.
     */
    public function credit(): static
    {
        return $this->state(fn (array $attributes) => [
            'direction' => TransactionDirection::Credit,
        ]);
    }

    /**
     * Indicate that money went out of the account.
     */
    public function debit(): static
    {
        return $this->state(fn (array $attributes) => [
            'direction' => TransactionDirection::Debit,
        ]);
    }
}
