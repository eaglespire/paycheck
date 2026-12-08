<?php

namespace App\Services\Practices;

use App\Enums\AuditEvent;
use App\Models\Business;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Make an accounting practice the accountant for a business. Everyone in the
 * practice can then work in the business as its accountant, and the
 * practice's plan pays for it.
 */
class LinkPractice
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(Business $client, Business $practice, User $actor): Business
    {
        if (! $practice->isPractice() || $client->isPractice()) {
            throw new InvalidArgumentException('Only a business can be linked to an accounting practice.');
        }

        return DB::transaction(function () use ($client, $practice, $actor): Business {
            $client->forceFill(['practice_id' => $practice->getKey(), 'practice_linked_at' => now()])->save();
            $client->setRelation('practice', $practice);

            $this->recordActivity->handle(AuditEvent::PracticeLinked, $client, $practice, ['label' => $practice->name], $actor);
            $this->recordActivity->handle(AuditEvent::ClientAdded, $practice, $client, ['label' => $client->name], $actor);

            return $client;
        });
    }
}
