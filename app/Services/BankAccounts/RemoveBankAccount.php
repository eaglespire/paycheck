<?php

namespace App\Services\BankAccounts;

use App\Models\BankAccount;

/**
 * Remove a bank account from a business.
 *
 * The account is soft deleted and its transactions are kept. They still count
 * toward turnover: removing an account must never hide income.
 */
class RemoveBankAccount
{
    public function handle(BankAccount $bankAccount): void
    {
        $bankAccount->delete();
    }
}
