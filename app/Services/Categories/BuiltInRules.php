<?php

namespace App\Services\Categories;

use App\Enums\TransactionDirection;

/**
 * Rules every business gets for lines Nigerian banks print the same way,
 * such as SMS alert charges and stamp duty. They point at the starter
 * categories by name, so a business that renamed or archived one simply
 * doesn't get that rule. A business's own rules always come first.
 */
class BuiltInRules
{
    /**
     * Phrase => [category name, the direction it applies to, or null for both].
     *
     * @var array<string, array{0: string, 1: TransactionDirection|null}>
     */
    public const array Rules = [
        'SMS ALERT' => ['Bank charges', TransactionDirection::Debit],
        'SMS CHARGE' => ['Bank charges', TransactionDirection::Debit],
        'SMS CHARGES' => ['Bank charges', TransactionDirection::Debit],
        'SMS NOTIFICATION' => ['Bank charges', TransactionDirection::Debit],
        'STAMP DUTY' => ['Bank charges', TransactionDirection::Debit],
        'MAINTENANCE FEE' => ['Bank charges', TransactionDirection::Debit],
        'MAINT FEE' => ['Bank charges', TransactionDirection::Debit],
        'ACCOUNT MAINTENANCE' => ['Bank charges', TransactionDirection::Debit],
        'CARD MAINTENANCE' => ['Bank charges', TransactionDirection::Debit],
        'COT' => ['Bank charges', TransactionDirection::Debit],
        'VAT ON' => ['Bank charges', TransactionDirection::Debit],
        'NIP CHARGE' => ['Bank charges', TransactionDirection::Debit],
        'TRANSFER CHARGE' => ['Bank charges', TransactionDirection::Debit],
        'TRANSFER FEE' => ['Bank charges', TransactionDirection::Debit],
        'ATM CHARGE' => ['Bank charges', TransactionDirection::Debit],
        'ATM FEE' => ['Bank charges', TransactionDirection::Debit],
        'EMTL' => ['Taxes & levies', TransactionDirection::Debit],
        'ELECTRONIC MONEY TRANSFER LEVY' => ['Taxes & levies', TransactionDirection::Debit],
        'AIRTIME' => ['Airtime & data', TransactionDirection::Debit],
        'DATA BUNDLE' => ['Airtime & data', TransactionDirection::Debit],
        'DATA PURCHASE' => ['Airtime & data', TransactionDirection::Debit],
        'MOBILE DATA' => ['Airtime & data', TransactionDirection::Debit],
        'IKEDC' => ['Diesel & power', TransactionDirection::Debit],
        'EKEDC' => ['Diesel & power', TransactionDirection::Debit],
        'AEDC' => ['Diesel & power', TransactionDirection::Debit],
        'IBEDC' => ['Diesel & power', TransactionDirection::Debit],
        'PHED' => ['Diesel & power', TransactionDirection::Debit],
        'EEDC' => ['Diesel & power', TransactionDirection::Debit],
        'KEDCO' => ['Diesel & power', TransactionDirection::Debit],
        'PREPAID METER' => ['Diesel & power', TransactionDirection::Debit],
        'ELECTRICITY' => ['Diesel & power', TransactionDirection::Debit],
        'REVERSAL' => ['Reversals & refunds', null],
        'REVERSED' => ['Reversals & refunds', null],
        'REFUND' => ['Reversals & refunds', null],
    ];
}
