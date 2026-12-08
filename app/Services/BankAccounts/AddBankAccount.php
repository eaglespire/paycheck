<?php

namespace App\Services\BankAccounts;

use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\Business;
use Illuminate\Support\Facades\DB;

/**
 * Add a bank account to a business, in its bank's currency.
 *
 * If the business removed this same account before, it is restored instead,
 * so its old statements and transactions are joined up with it again.
 */
class AddBankAccount
{
    public function handle(Business $business, Bank $bank, string $accountNumber, string $accountName): BankAccount
    {
        return DB::transaction(function () use ($business, $bank, $accountNumber, $accountName): BankAccount {
            $removed = $business->bankAccounts()
                ->onlyTrashed()
                ->whereBelongsTo($bank)
                ->where('account_number', $accountNumber)
                ->lockForUpdate()
                ->first();

            if ($removed === null) {
                return $business->bankAccounts()->create([
                    'bank_id' => $bank->id,
                    'account_number' => $accountNumber,
                    'account_name' => $accountName,
                    'currency' => $bank->currency,
                ]);
            }

            $removed->restore();
            $removed->update(['account_name' => $accountName]);

            return $removed;
        });
    }
}
