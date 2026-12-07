<?php

namespace App\Enums;

enum BusinessRole: string
{
    case Owner = 'owner';
    case Staff = 'staff';
    case Accountant = 'accountant';

    /**
     * Get the label shown to users.
     */
    public function label(): string
    {
        return match ($this) {
            self::Owner => __('Owner'),
            self::Staff => __('Staff'),
            self::Accountant => __('Accountant'),
        };
    }
}
