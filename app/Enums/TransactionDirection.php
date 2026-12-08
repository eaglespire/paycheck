<?php

namespace App\Enums;

/**
 * Whether money came into the account or went out of it.
 */
enum TransactionDirection: string
{
    case Credit = 'credit';
    case Debit = 'debit';

    /**
     * Get the label shown to users.
     */
    public function label(): string
    {
        return match ($this) {
            self::Credit => __('Money in'),
            self::Debit => __('Money out'),
        };
    }
}
