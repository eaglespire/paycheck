<?php

namespace App\Services\Businesses;

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\User;
use InvalidArgumentException;

/**
 * Take a member out of a business, whether the owner removes them or they leave.
 */
class RemoveMember
{
    public function handle(Business $business, User $member): void
    {
        if ($member->roleIn($business) === BusinessRole::Owner) {
            throw new InvalidArgumentException('The owner cannot be removed from the business.');
        }

        $business->users()->detach($member);
    }
}
