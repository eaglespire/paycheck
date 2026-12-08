<?php

namespace App\Services\Businesses;

use App\Enums\AuditEvent;
use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use App\Services\Billing\OpenSubscription;
use App\Services\Categories\SeedDefaultCategories;
use Illuminate\Support\Facades\DB;

/**
 * Create a business, make the creator its owner, and give it the starter
 * categories and its subscription: a free trial if it is their first business.
 */
class CreateBusiness
{
    public function __construct(
        private SeedDefaultCategories $seedDefaultCategories,
        private RecordActivity $recordActivity,
        private OpenSubscription $openSubscription,
    ) {}

    /**
     * @param  array{type: string, name: string, rc_number?: string|null, tin?: string|null, is_professional_services: bool, financial_year_start_month: int}  $attributes
     */
    public function handle(User $owner, array $attributes): Business
    {
        return DB::transaction(function () use ($owner, $attributes): Business {
            $business = Business::create($attributes);

            $business->users()->attach($owner, ['role' => BusinessRole::Owner]);

            $this->seedDefaultCategories->handle($business);

            $this->openSubscription->handle($business, $owner);

            $this->recordActivity->handle(AuditEvent::BusinessCreated, $business, $business, ['label' => $business->name], $owner);

            return $business;
        });
    }
}
