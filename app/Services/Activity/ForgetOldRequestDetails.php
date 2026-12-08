<?php

namespace App\Services\Activity;

use App\Models\AuditLog;

/**
 * Clear the IP address and browser details from old audit log entries.
 *
 * This is the only change ever made to an entry. It runs as a plain query,
 * so it goes around the model's refusal to update entries.
 */
class ForgetOldRequestDetails
{
    /**
     * @return int The number of entries cleared.
     */
    public function handle(): int
    {
        $cutoff = now()->subMonths(config()->integer('audit.forget_request_details_after_months'));

        return AuditLog::query()
            ->where('created_at', '<', $cutoff)
            ->where(fn ($query) => $query->whereNotNull('ip_address')->orWhereNotNull('user_agent'))
            ->toBase()
            ->update(['ip_address' => null, 'user_agent' => null]);
    }
}
