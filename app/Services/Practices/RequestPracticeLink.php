<?php

namespace App\Services\Practices;

use App\Enums\AuditEvent;
use App\Enums\LinkRequestStatus;
use App\Models\Business;
use App\Models\PracticeLinkRequest;
use App\Models\User;
use App\Notifications\PracticeLinkRequested;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Ask the owner of a business that is already on Paycheck to make this
 * accounting firm its accountant, or send the request again.
 *
 * The email goes out whether or not the address has an account, so the firm
 * can't use this to find out who uses Paycheck. Sending to the same address
 * again replaces the old request: its link stops working and the expiry
 * starts over.
 */
class RequestPracticeLink
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(Business $practice, User $requester, string $email): PracticeLinkRequest
    {
        $token = Str::random(64);

        $linkRequest = DB::transaction(function () use ($practice, $requester, $email, $token): PracticeLinkRequest {
            $linkRequest = $practice->linkRequests()->firstOrNew(['email' => mb_strtolower(trim($email))]);
            $isResend = $linkRequest->exists;

            $linkRequest->forceFill([
                'token_hash' => PracticeLinkRequest::hashToken($token),
                'requested_by_id' => $requester->getKey(),
                'status' => LinkRequestStatus::Pending,
                'business_id' => null,
                'responded_by_id' => null,
                'responded_at' => null,
                'expires_at' => now()->addDays(config()->integer('businesses.link_requests.expire_after_days')),
            ])->save();

            $this->recordActivity->handle(
                $isResend ? AuditEvent::LinkRequestResent : AuditEvent::LinkRequestSent,
                $practice,
                $linkRequest,
                ['email' => $linkRequest->email],
                $requester,
            );

            return $linkRequest;
        });

        Notification::route('mail', $linkRequest->email)
            ->notify(new PracticeLinkRequested($linkRequest, $token));

        return $linkRequest;
    }
}
