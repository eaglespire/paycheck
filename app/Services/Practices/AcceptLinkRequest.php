<?php

namespace App\Services\Practices;

use App\Enums\AuditEvent;
use App\Enums\BusinessRole;
use App\Enums\LinkRequestStatus;
use App\Models\Business;
use App\Models\PracticeLinkRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The owner accepts an accounting firm's request for one of their businesses.
 * The firm becomes the business's accountant; any firm it had before is
 * removed first, and both changes are logged.
 *
 * The link was emailed to the owner's address, so accepting it also verifies
 * their email.
 */
class AcceptLinkRequest
{
    public function __construct(
        private LinkPractice $linkPractice,
        private UnlinkPractice $unlinkPractice,
    ) {}

    public function handle(PracticeLinkRequest $linkRequest, User $owner, Business $business): Business
    {
        return DB::transaction(function () use ($linkRequest, $owner, $business): Business {
            /** @var PracticeLinkRequest $linkRequest Locked, so two clicks can't both accept it. */
            $linkRequest = PracticeLinkRequest::query()->whereKey($linkRequest->getKey())->lockForUpdate()->firstOrFail();
            $practice = $linkRequest->practice;

            if (! $linkRequest->isOpen() || ! $linkRequest->isFor($owner)) {
                throw new InvalidArgumentException('The request is no longer open, or was sent to someone else.');
            }

            if ($owner->roleIn($business) !== BusinessRole::Owner || $business->isPractice() || $business->is($practice)) {
                throw new InvalidArgumentException('Only the owner can link one of their businesses to an accounting firm.');
            }

            if ($business->practice_id !== $practice->getKey()) {
                $this->unlinkPractice->handle($business, $owner);
                $this->linkPractice->handle($business, $practice, $owner, AuditEvent::LinkRequestAccepted);
            }

            $linkRequest->forceFill([
                'status' => LinkRequestStatus::Accepted,
                'business_id' => $business->getKey(),
                'responded_by_id' => $owner->getKey(),
                'responded_at' => now(),
            ])->save();

            if (! $owner->hasVerifiedEmail()) {
                $owner->markEmailAsVerified();
            }

            return $business;
        });
    }
}
