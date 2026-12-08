<?php

namespace App\Services\Practices;

use App\Enums\AuditEvent;
use App\Models\Business;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;

/**
 * Stop an accounting practice managing a business, from either side. The
 * practice's people lose access straight away; the business and its records
 * stay as they are, with the same owner.
 */
class UnlinkPractice
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(Business $client, User $actor): void
    {
        $practice = $client->practice;

        if ($practice === null) {
            return;
        }

        DB::transaction(function () use ($client, $practice, $actor): void {
            $client->forceFill(['practice_id' => null, 'practice_linked_at' => null])->save();
            $client->unsetRelation('practice');

            $this->recordActivity->handle(AuditEvent::PracticeRemoved, $client, $practice, ['label' => $practice->name], $actor);
            $this->recordActivity->handle(AuditEvent::ClientRemoved, $practice, $client, ['label' => $client->name], $actor);
        });
    }
}
