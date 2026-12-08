<?php

namespace App\Enums;

/**
 * Where a transaction record came from.
 */
enum TransactionSource: string
{
    case Statement = 'statement';
    case Manual = 'manual';

    /**
     * Get the label shown to users.
     */
    public function label(): string
    {
        return match ($this) {
            self::Statement => __('Bank statement'),
            self::Manual => __('Added by hand'),
        };
    }
}
