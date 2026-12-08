<?php

namespace App\Services\BankAccounts;

use App\Enums\AuditEvent;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\Business;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;

/**
 * Add a bank account to a business, in its bank's currency.
 *
 * If the business removed this same account before, it is restored instead,
 * so its old statements and transactions are joined up with it again.
 *
 * Pass the name the bank confirmed, if any. A restored account keeps its
 * earlier confirmation when this one couldn't be made.
 */
class AddBankAccount
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(Business $business, Bank $bank, string $accountNumber, string $accountName, ?string $verifiedAccountName = null): BankAccount
    {
        return DB::transaction(function () use ($business, $bank, $accountNumber, $accountName, $verifiedAccountName): BankAccount {
            $verification = $verifiedAccountName === null
                ? []
                : ['verified_account_name' => $verifiedAccountName, 'name_verified_at' => now()];

            $removed = $business->bankAccounts()
                ->onlyTrashed()
                ->whereBelongsTo($bank)
                ->where('account_number', $accountNumber)
                ->lockForUpdate()
                ->first();

            if ($removed === null) {
                $bankAccount = $business->bankAccounts()->create([
                    'bank_id' => $bank->id,
                    'account_number' => $accountNumber,
                    'account_name' => $accountName,
                    'currency' => $bank->currency,
                    ...$verification,
                ])->setRelation('bank', $bank);

                $this->recordActivity->handle(AuditEvent::BankAccountAdded, $business, $bankAccount, [
                    'label' => $bankAccount->auditLabel(),
                    'name_verified' => $verifiedAccountName !== null,
                ]);

                return $bankAccount;
            }

            $removed->restore();
            $removed->update(['account_name' => $accountName, ...$verification]);
            $removed->setRelation('bank', $bank);

            $this->recordActivity->handle(AuditEvent::BankAccountRestored, $business, $removed, [
                'label' => $removed->auditLabel(),
                'name_verified' => $removed->isNameVerified(),
            ]);

            return $removed;
        });
    }
}
