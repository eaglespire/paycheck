<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * A Nigerian Tax Identification Number (TIN) for a business, in one of the
 * two formats in use: the FIRS format (8 digits, a dash, 4 digits, e.g.
 * 12345678-0001) or the 10-digit format issued by the Joint Tax Board.
 *
 * These formats should be confirmed by a tax professional as FIRS becomes the
 * Nigeria Revenue Service (NRS). This only checks the format, not that the
 * TIN is real or belongs to this business.
 */
class TaxId implements ValidationRule
{
    /**
     * Write a TIN the standard way: without spaces, and with the dash in a
     * 12-digit FIRS TIN, e.g. "1234 5678 0001" becomes "12345678-0001".
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = preg_replace('/\s+/', '', $value) ?? $value;

        if (preg_match('/^(\d{8})(\d{4})$/', $value, $matches) === 1) {
            return $matches[1].'-'.$matches[2];
        }

        return $value;
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^(\d{8}-\d{4}|\d{10})$/', $value) !== 1) {
            $fail(__('Enter a TIN like 12345678-0001, or a 10-digit TIN.'));
        }
    }
}
