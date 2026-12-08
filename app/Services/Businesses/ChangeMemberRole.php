<?php

namespace App\Services\Businesses;

use App\Enums\AuditEvent;
use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Change a member's role between the roles the owner can hand out.
 */
class ChangeMemberRole
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(Business $business, User $member, BusinessRole $role): void
    {
        $currentRole = $member->roleIn($business);

        if (! in_array($role, BusinessRole::assignable(), true) || $currentRole === BusinessRole::Owner) {
            throw new InvalidArgumentException('The owner’s role cannot be changed and ownership cannot be given away.');
        }

        if ($currentRole === $role) {
            return;
        }

        DB::transaction(function () use ($business, $member, $role, $currentRole): void {
            $business->users()->updateExistingPivot($member->getKey(), ['role' => $role]);

            $this->recordActivity->handle(AuditEvent::MemberRoleChanged, $business, $member, [
                'label' => $member->name,
                'from' => $currentRole?->value,
                'to' => $role->value,
            ]);
        });
    }
}
