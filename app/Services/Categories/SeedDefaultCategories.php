<?php

namespace App\Services\Categories;

use App\Enums\CategoryKind;
use App\Models\Business;

/**
 * Give a business its own copy of the starter categories.
 *
 * Safe to run again: categories the business already has (by name) are left alone.
 */
class SeedDefaultCategories
{
    /**
     * The starter categories, by name, with what each one means for the books.
     *
     * "Reversals & refunds" is a transfer on purpose: a failed transfer credited
     * back is not income and must not count toward turnover.
     *
     * @var array<string, CategoryKind>
     */
    public const DEFAULTS = [
        'Sales' => CategoryKind::Income,
        'Other income' => CategoryKind::Income,
        'Stock purchases' => CategoryKind::Expense,
        'Salaries & wages' => CategoryKind::Expense,
        'Rent' => CategoryKind::Expense,
        'Diesel & power' => CategoryKind::Expense,
        'Transport & logistics' => CategoryKind::Expense,
        'Bank charges' => CategoryKind::Expense,
        'Airtime & data' => CategoryKind::Expense,
        'Taxes & levies' => CategoryKind::Expense,
        'Other expenses' => CategoryKind::Expense,
        'Between own accounts' => CategoryKind::Transfer,
        'Reversals & refunds' => CategoryKind::Transfer,
        'Loans received' => CategoryKind::Financing,
        'Loan repayments' => CategoryKind::Financing,
        'Owner contributions' => CategoryKind::Financing,
        'Owner drawings' => CategoryKind::Financing,
    ];

    public function handle(Business $business): void
    {
        foreach (self::DEFAULTS as $name => $kind) {
            $business->categories()->firstOrCreate(['name' => $name], ['kind' => $kind]);
        }
    }
}
