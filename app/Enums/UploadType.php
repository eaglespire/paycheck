<?php

namespace App\Enums;

/**
 * What kind of document a file upload holds.
 */
enum UploadType: string
{
    case BankStatement = 'bank_statement';

    /**
     * Get the label shown to users.
     */
    public function label(): string
    {
        return match ($this) {
            self::BankStatement => __('Bank statement'),
        };
    }
}
