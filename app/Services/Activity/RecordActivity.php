<?php

namespace App\Services\Activity;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Write an entry to the audit log.
 *
 * Call it inside the same database transaction as the change it records, so
 * either both are saved or neither is. Never put passwords, tokens, links or
 * full account numbers in the properties.
 */
class RecordActivity
{
    /**
     * @param  array<string, mixed>  $properties  What changed, plus a readable "label" for the subject.
     * @param  User|null  $actor  Who did it. Defaults to the signed-in user; empty for automatic jobs.
     */
    public function handle(AuditEvent $event, ?Business $business = null, ?Model $subject = null, array $properties = [], ?User $actor = null): AuditLog
    {
        $actor ??= Auth::user();
        $request = request();

        return AuditLog::create([
            'business_id' => $business?->getKey(),
            'actor_type' => $actor?->getMorphClass(),
            'actor_id' => $actor?->getKey(),
            'event' => $event,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent() === null ? null : Str::limit($request->userAgent(), 250, ''),
        ]);
    }
}
