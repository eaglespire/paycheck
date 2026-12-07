<?php

namespace App\Services\Businesses;

use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Add the user to the invited business and use up the invitation.
 *
 * The link was emailed to the invited address, so accepting it also proves
 * the user owns that address and verifies their email.
 */
class AcceptInvitation
{
    public function handle(BusinessInvitation $invitation, User $user): Business
    {
        if (! $invitation->isFor($user) || $invitation->isExpired()) {
            throw new InvalidArgumentException('The invitation is expired or belongs to someone else.');
        }

        return DB::transaction(function () use ($invitation, $user): Business {
            $business = $invitation->business;

            if ($user->roleIn($business) === null) {
                $business->users()->attach($user, ['role' => $invitation->role]);
            }

            $invitation->delete();

            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }

            return $business;
        });
    }
}
