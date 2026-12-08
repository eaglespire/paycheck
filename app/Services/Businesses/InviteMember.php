<?php

namespace App\Services\Businesses;

use App\Enums\AuditEvent;
use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\User;
use App\Notifications\InvitedToBusiness;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;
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
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(Business $business, User $inviter, string $email, BusinessRole $role): BusinessInvitation
    {
        $token = Str::random(64);

        $invitation = DB::transaction(function () use ($business, $inviter, $email, $role, $token): BusinessInvitation {
            $invitation = $business->invitations()->updateOrCreate(
                ['email' => mb_strtolower($email)],
                [
                    'role' => $role,
                    'token_hash' => BusinessInvitation::hashToken($token),
                    'invited_by_id' => $inviter->getKey(),
                    'expires_at' => now()->addDays(config()->integer('businesses.invitations.expire_after_days')),
                ],
            );

            $this->recordActivity->handle(
                $invitation->wasRecentlyCreated ? AuditEvent::InvitationSent : AuditEvent::InvitationResent,
                $business,
                $invitation,
                ['email' => $invitation->email, 'role' => $role->value],
                $inviter,
            );

            return $invitation;
        });

        Notification::route('mail', $invitation->email)
            ->notify(new InvitedToBusiness($invitation, $token));

        return $invitation;
    }
}
