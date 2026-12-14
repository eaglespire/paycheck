<?php

namespace App\Enums;

/**
 * How a transaction got its category.
 *
 * Rows categorised by a rule are labelled "auto" so a person can see what
 * to check; a person's own choice is never overwritten by a rule. Matched
 * rows are one half of money moved between the business's own accounts.
 */
enum CategorySource: string
{
    case Manual = 'manual';
    case Rule = 'rule';
    case BuiltIn = 'built_in';
    case Matched = 'matched';

    /**
     * Say how the row was filed, for exports.
     */
    public function label(): string
    {
        return match ($this) {
            self::Manual => __('By a person'),
            self::Rule => __('By a rule'),
            self::BuiltIn => __('By a built-in rule'),
            self::Matched => __('Paired as a transfer'),
        };
    }

    /**
     * Determine whether the category was set without a person choosing it.
     */
    public function isAutomatic(): bool
    {
        return $this !== self::Manual;
    }
}
