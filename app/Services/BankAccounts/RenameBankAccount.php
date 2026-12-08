<?php

namespace App\Services\BankAccounts;

use App\Enums\AuditEvent;
use App\Models\BankAccount;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;

/**
 * Change the name shown on a bank account.
 *
 * The bank and account number cannot change: statements belong to that real
 * account. To fix a wrong number, remove the account and add it again.
 */
class RenameBankAccount
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(BankAccount $bankAccount, string $accountName): BankAccount
    {
        $previousName = $bankAccount->account_name;

        if ($previousName === $accountName) {
            return $bankAccount;
        }

        return DB::transaction(function () use ($bankAccount, $accountName, $previousName): BankAccount {
            $bankAccount->update(['account_name' => $accountName]);

            $this->recordActivity->handle(AuditEvent::BankAccountRenamed, $bankAccount->business, $bankAccount, [
                'label' => $bankAccount->auditLabel(),
                'from' => $previousName,
                'to' => $accountName,
            ]);

            return $bankAccount;
        });
    }
}
