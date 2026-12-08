<?php

namespace App\Services\Businesses;

use App\Enums\AuditEvent;
use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Take a member out of a business, whether the owner removes them or they leave.
 */
class RemoveMember
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(Business $business, User $member): void
    {
        $role = $member->roleIn($business);

        if ($role === BusinessRole::Owner) {
            throw new InvalidArgumentException('The owner cannot be removed from the business.');
        }

        DB::transaction(function () use ($business, $member, $role): void {
            $business->users()->detach($member);

            $this->recordActivity->handle(
                Auth::user()?->is($member) ? AuditEvent::MemberLeft : AuditEvent::MemberRemoved,
                $business,
                $member,
                ['label' => $member->name, 'role' => $role?->value],
            );
        });
    }
}
