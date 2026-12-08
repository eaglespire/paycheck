<?php

namespace App\Services\BankAccounts;

use App\Models\BankAccount;
use App\Models\Business;
use Illuminate\Support\Facades\DB;

/**
 * Add a bank account to a business.
 *
 * If the business removed this same account before, it is restored instead,
 * so its old statements and transactions are joined up with it again.
 */
class AddBankAccount
{
    /**
     * @param  array{bank: string, account_number: string, account_name: string}  $attributes
     */
    public function handle(Business $business, array $attributes): BankAccount
    {
        return DB::transaction(function () use ($business, $attributes): BankAccount {
            $removed = $business->bankAccounts()
                ->onlyTrashed()
                ->where('bank', $attributes['bank'])
                ->where('account_number', $attributes['account_number'])
                ->lockForUpdate()
                ->first();

            if ($removed === null) {
                return $business->bankAccounts()->create($attributes);
            }

            $removed->restore();
            $removed->update(['account_name' => $attributes['account_name']]);

            return $removed;
        });
    }
}
