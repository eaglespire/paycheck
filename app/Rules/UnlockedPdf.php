<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * The file must be a PDF that opens without a password.
 *
 * Many Nigerian banks email statements locked with a password, and a locked
 * PDF can't be read. A locked PDF names its encryption settings with an
 * "/Encrypt" entry, which is what this looks for.
 */
class UnlockedPdf implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! is_readable($value->getRealPath())) {
            return;
        }

        $contents = (string) file_get_contents($value->getRealPath());

        if (! str_contains(substr($contents, 0, 1024), '%PDF-')) {
            $fail(__('Choose a PDF file.'));

            return;
        }

        if (preg_match('#/Encrypt\s*\d+\s+\d+\s+R|/Encrypt\s*<<#', $contents) === 1) {
            $fail(__('This PDF is locked with a password. Open it, save a copy without the password (or “Print to PDF”), and upload that.'));
        }
    }
}
