<?php

namespace App\Enums;

/**
 * What a category means for the books.
 *
 * Only credits in an income category count toward turnover. Transfers and
 * financing move money without being earned or spent.
 */
enum CategoryKind: string
{
    case Income = 'income';
    case Expense = 'expense';
    case Transfer = 'transfer';
    case Financing = 'financing';

    /**
     * Get the label shown to users.
     */
    public function label(): string
    {
        return match ($this) {
            self::Income => __('Income'),
            self::Expense => __('Expense'),
            self::Transfer => __('Transfer'),
            self::Financing => __('Financing'),
        };
    }

    /**
     * Determine whether money in this kind of category counts toward turnover.
     */
    public function countsTowardTurnover(): bool
    {
        return $this === self::Income;
    }
}
