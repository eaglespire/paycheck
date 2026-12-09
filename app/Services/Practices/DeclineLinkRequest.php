<?php

namespace App\Services\Practices;

use App\Enums\AuditEvent;
use App\Enums\LinkRequestStatus;
use App\Models\PracticeLinkRequest;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The owner turns down an accounting firm's request. Nothing is linked; the
 * firm sees "Declined" on its Clients page. No email is sent.
 */
class DeclineLinkRequest
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(PracticeLinkRequest $linkRequest, User $user): void
    {
        DB::transaction(function () use ($linkRequest, $user): void {
            /** @var PracticeLinkRequest $linkRequest */
            $linkRequest = PracticeLinkRequest::query()->whereKey($linkRequest->getKey())->lockForUpdate()->firstOrFail();

            if (! $linkRequest->isOpen() || ! $linkRequest->isFor($user)) {
                throw new InvalidArgumentException('The request is no longer open, or was sent to someone else.');
            }

            $linkRequest->forceFill([
                'status' => LinkRequestStatus::Declined,
                'responded_by_id' => $user->getKey(),
                'responded_at' => now(),
            ])->save();

            $this->recordActivity->handle(AuditEvent::LinkRequestDeclined, $linkRequest->practice, $linkRequest, [
                'email' => $linkRequest->email,
            ], $user);
        });
    }
}
