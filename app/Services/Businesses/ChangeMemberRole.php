<?php

namespace App\Services\Businesses;

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\User;
use InvalidArgumentException;

/**
 * Change a member's role between the roles the owner can hand out.
 */
class ChangeMemberRole
{
    public function handle(Business $business, User $member, BusinessRole $role): void
    {
        if (! in_array($role, BusinessRole::assignable(), true) || $member->roleIn($business) === BusinessRole::Owner) {
            throw new InvalidArgumentException('The owner’s role cannot be changed and ownership cannot be given away.');
        }

        $business->users()->updateExistingPivot($member->getKey(), ['role' => $role]);
    }
}
