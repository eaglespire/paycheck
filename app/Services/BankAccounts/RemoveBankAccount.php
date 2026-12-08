<?php

namespace App\Services\BankAccounts;

use App\Enums\AuditEvent;
use App\Models\BankAccount;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;

/**
 * Remove a bank account from a business.
 *
 * The account is soft deleted and its transactions are kept. They still count
 * toward turnover: removing an account must never hide income.
 */
class RemoveBankAccount
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(BankAccount $bankAccount): void
    {
        DB::transaction(function () use ($bankAccount): void {
            $bankAccount->delete();

            $this->recordActivity->handle(AuditEvent::BankAccountRemoved, $bankAccount->business, $bankAccount, [
                'label' => $bankAccount->auditLabel(),
            ]);
        });
    }
}
