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

    /**
     * @param  AuditEvent  $practiceEvent  What the firm's activity log says: "added as a client" when the
     *                                     firm did it, or "accepted the request" when the owner did.
     */
    public function handle(Business $client, Business $practice, User $actor, AuditEvent $practiceEvent = AuditEvent::ClientAdded): Business
    {
        if (! $practice->isPractice() || $client->isPractice()) {
            throw new InvalidArgumentException('Only a business can be linked to an accounting practice.');
        }

        return DB::transaction(function () use ($client, $practice, $actor, $practiceEvent): Business {
            $client->forceFill(['practice_id' => $practice->getKey(), 'practice_linked_at' => now()])->save();
            $client->setRelation('practice', $practice);

            $this->recordActivity->handle(AuditEvent::PracticeLinked, $client, $practice, ['label' => $practice->name], $actor);
            $this->recordActivity->handle($practiceEvent, $practice, $client, ['label' => $client->name], $actor);

            return $client;
        });
    }
}
