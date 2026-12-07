<?php

namespace App\Enums;

enum BusinessType: string
{
    case Business = 'business';
    case Practice = 'practice';

    /**
     * Get the label shown to users.
     */
    public function label(): string
    {
        return match ($this) {
            self::Business => __('Business'),
            self::Practice => __('Accounting practice'),
        };
    }

    /**
     * Get the short explanation shown when choosing a type.
     */
    public function description(): string
    {
        return match ($this) {
            self::Business => __('You sell goods or services and want to track your own payments and records.'),
            self::Practice => __('You keep the books for client businesses and want to manage them in one place.'),
        };
    }

    /**
     * Get the icon used for this type.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Business => 'building-office',
            self::Practice => 'users',
        };
    }
}
