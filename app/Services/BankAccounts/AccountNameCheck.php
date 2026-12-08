<?php

namespace App\Services\BankAccounts;

use App\Enums\AccountNameCheckStatus;
use App\Models\Bank;

/**
 * The answer to "whose name is on this account?", returned by CheckBankAccountName.
 */
final readonly class AccountNameCheck
{
    public function __construct(
        public AccountNameCheckStatus $status,
        public Bank $bank,
        public ?string $accountName = null,
    ) {}

    /**
     * Get the name the bank confirmed, or null when it wasn't confirmed.
     */
    public function verifiedAccountName(): ?string
    {
        return $this->status === AccountNameCheckStatus::Verified ? $this->accountName : null;
    }

    /**
     * Get the sentence shown under the account number.
     */
    public function message(): string
    {
        $bank = $this->bank->displayName();

        return match ($this->status) {
            AccountNameCheckStatus::Verified => __(':bank confirmed the name on this account.', ['bank' => $bank]),
            AccountNameCheckStatus::NotFound => __(':bank couldn’t find this account number. Check it, or add the account anyway.', ['bank' => $bank]),
            AccountNameCheckStatus::Skipped => $this->bank->currency === 'NGN'
                ? __(':bank accounts can’t be checked automatically.', ['bank' => $bank])
                : __(':currency accounts can’t be checked automatically.', ['currency' => $this->bank->currency]),
            AccountNameCheckStatus::Unavailable => __('We couldn’t check the name right now. You can still add the account.'),
        };
    }

    /**
     * @return array{status: string, account_name: string|null, message: string}
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status->value,
            'account_name' => $this->verifiedAccountName(),
            'message' => $this->message(),
        ];
    }
}
