<?php

namespace App\Services\Practices;

use App\Enums\AuditEvent;
use App\Models\PracticeLinkRequest;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;

/**
 * Cancel an accounting firm's link request, so its emailed link stops working.
 */
class CancelLinkRequest
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(PracticeLinkRequest $linkRequest, User $actor): void
    {
        DB::transaction(function () use ($linkRequest, $actor): void {
            $linkRequest->delete();

            $this->recordActivity->handle(AuditEvent::LinkRequestCancelled, $linkRequest->practice, $linkRequest, [
                'email' => $linkRequest->email,
            ], $actor);
        });
    }
}
