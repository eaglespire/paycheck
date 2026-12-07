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

    /**
     * Get a one-line summary of what the role is for.
     */
    public function description(): string
    {
        return match ($this) {
            self::Owner => __('Full control, including billing and the team.'),
            self::Staff => __('Day-to-day work like checking payments and sending invoices.'),
            self::Accountant => __('Your bookkeeper or accountant, working on your records.'),
        };
    }

    /**
     * Get the roles the owner can give to other people.
     *
     * A business has one owner, so ownership cannot be handed out by invitation.
     *
     * @return list<self>
     */
    public static function assignable(): array
    {
        return [self::Staff, self::Accountant];
    }
}
