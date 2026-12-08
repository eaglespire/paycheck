<?php

namespace App\Services\Businesses;

use App\Enums\AuditEvent;
use App\Models\BusinessInvitation;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;

/**
 * Cancel an invitation so its link stops working.
 */
class CancelInvitation
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(BusinessInvitation $invitation): void
    {
        DB::transaction(function () use ($invitation): void {
            $invitation->delete();

            $this->recordActivity->handle(AuditEvent::InvitationCancelled, $invitation->business, $invitation, [
                'email' => $invitation->email,
                'role' => $invitation->role->value,
            ]);
        });
    }
}
