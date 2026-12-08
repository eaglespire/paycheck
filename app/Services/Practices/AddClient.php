<?php

namespace App\Services\Practices;

use App\Enums\BusinessType;
use App\Models\Business;
use App\Models\User;
use App\Services\Businesses\CreateBusiness;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Create a client business for an accounting practice, for clients who
 * aren't on Paycheck yet.
 *
 * The practice's owner owns the new business for now, so every business keeps
 * exactly one owner; handing it over to the client comes later. It gets no
 * free trial of its own: the practice's plan pays for it while it is linked.
 */
class AddClient
{
    public function __construct(
        private CreateBusiness $createBusiness,
        private LinkPractice $linkPractice,
    ) {}

    /**
     * @param  array{name: string, rc_number?: string|null, tin?: string|null, is_professional_services: bool, financial_year_start_month: int}  $attributes
     */
    public function handle(Business $practice, User $actor, array $attributes): Business
    {
        $owner = $practice->owner() ?? throw new RuntimeException("Practice {$practice->ulid} has no owner.");

        return DB::transaction(function () use ($practice, $actor, $attributes, $owner): Business {
            $client = $this->createBusiness->handle($owner, [...$attributes, 'type' => BusinessType::Business->value]);

            return $this->linkPractice->handle($client, $practice, $actor);
        });
    }
}
