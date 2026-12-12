<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A statement that can't be read, for a reason the person can act on, such
 * as "this isn't a bank statement". The message is shown to them as it is.
 *
 * Trying again won't help, so the job doesn't retry. Network and service
 * errors are thrown as other exceptions and are retried.
 */
class StatementUnreadable extends RuntimeException
{
    /**
     * The file isn't a bank statement.
     */
    public static function notAStatement(): self
    {
        return new self(__('This file doesn’t look like a bank statement. Upload the PDF statement from your bank.'));
    }

    /**
     * The statement is for an account in another currency.
     */
    public static function notNaira(string $currency): self
    {
        return new self(__('This statement is in :currency. Only naira statements can be read for now.', ['currency' => $currency]));
    }

    /**
     * The statement has more rows than one reading can hold.
     */
    public static function tooLong(): self
    {
        return new self(__('This statement is too long to read in one go. Download it from your bank in parts, such as one month at a time, and upload each part.'));
    }

    /**
     * The statement was read, but what came back didn't make sense.
     */
    public static function unclear(): self
    {
        return new self(__('We couldn’t read this statement clearly. If it’s a scan or a photo, download the PDF from your bank’s app or website instead.'));
    }

    /**
     * The AI declined to read the file.
     */
    public static function declined(): self
    {
        return new self(__('We couldn’t read this file. Make sure it’s a bank statement from your bank.'));
    }
}
