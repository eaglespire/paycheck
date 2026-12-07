<?php

namespace App\Services\Businesses;

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\User;
use App\Notifications\InvitedToBusiness;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Invite someone to a business by email, or re-send their invitation.
 *
 * Inviting the same address again replaces the old invitation, so its link
 * stops working and the expiry starts over.
 */
class InviteMember
{
    public function handle(Business $business, User $inviter, string $email, BusinessRole $role): BusinessInvitation
    {
        $token = Str::random(64);

        $invitation = $business->invitations()->updateOrCreate(
            ['email' => mb_strtolower($email)],
            [
                'role' => $role,
                'token_hash' => BusinessInvitation::hashToken($token),
                'invited_by_id' => $inviter->getKey(),
                'expires_at' => now()->addDays(config()->integer('businesses.invitations.expire_after_days')),
            ],
        );

        Notification::route('mail', $invitation->email)
            ->notify(new InvitedToBusiness($invitation, $token));

        return $invitation;
    }
}
