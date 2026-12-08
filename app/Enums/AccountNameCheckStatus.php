<?php

namespace App\Enums;

/**
 * The outcome of asking the bank, through Paystack, whose name is on an account.
 */
enum AccountNameCheckStatus: string
{
    /** The bank confirmed the name on the account. */
    case Verified = 'verified';

    /** The bank couldn't find the number. Usually a typo. */
    case NotFound = 'not_found';

    /** Accounts at this bank can't be checked, such as dollar accounts. */
    case Skipped = 'skipped';

    /** Paystack couldn't be asked right now. */
    case Unavailable = 'unavailable';
}
