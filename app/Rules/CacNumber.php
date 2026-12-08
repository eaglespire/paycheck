<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * A Corporate Affairs Commission (CAC) registration number: a prefix for the
 * kind of entity, then digits. RC is a limited company, BN a business name,
 * IT an incorporated trustee, LP a limited partnership and LLP a limited
 * liability partnership.
 *
 * This only checks the format. It can't tell whether the number is real or
 * belongs to this business; that needs a CAC lookup.
 */
class CacNumber implements ValidationRule
{
    /**
     * The prefixes CAC uses. LLP comes before LP so the longer one matches first.
     *
     * @var list<string>
     */
    public const PREFIXES = ['RC', 'BN', 'IT', 'LLP', 'LP'];

    /**
     * Write a CAC number the standard way, e.g. "rc-1234567" becomes "RC 1234567".
     * Anything that doesn't look like a CAC number is returned trimmed but
     * otherwise unchanged, so validation can reject it.
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        if (preg_match(self::pattern('[\s.\/-]*'), $value, $matches) === 1) {
            return strtoupper($matches['prefix']).' '.$matches['digits'];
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
        if (! is_string($value) || preg_match(self::pattern(' '), $value) !== 1) {
            $fail(__('Enter the CAC number with its prefix, for example RC 1234567 or BN 3456789.'));
        }
    }

    /**
     * Build the pattern: a prefix, the given separator, then 1 to 8 digits.
     */
    private static function pattern(string $separator): string
    {
        return '/^(?<prefix>'.implode('|', self::PREFIXES).')'.$separator.'(?<digits>\d{1,8})$/i';
    }
}
