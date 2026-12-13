<?php

namespace App\Enums;

/**
 * How a transaction got its category.
 *
 * Rows categorised by a rule are labelled "auto" so a person can see what
 * to check; a person's own choice is never overwritten by a rule.
 */
enum CategorySource: string
{
    case Manual = 'manual';
    case Rule = 'rule';
    case BuiltIn = 'built_in';

    /**
     * Determine whether the category was set without a person choosing it.
     */
    public function isAutomatic(): bool
    {
        return $this !== self::Manual;
    }
}
