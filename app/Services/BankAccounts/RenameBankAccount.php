<?php

namespace App\Services\BankAccounts;

use App\Models\BankAccount;

/**
 * Change the name shown on a bank account.
 *
 * The bank and account number cannot change: statements belong to that real
 * account. To fix a wrong number, remove the account and add it again.
 */
class RenameBankAccount
{
    public function handle(BankAccount $bankAccount, string $accountName): BankAccount
    {
        $bankAccount->update(['account_name' => $accountName]);

        return $bankAccount;
    }
}
