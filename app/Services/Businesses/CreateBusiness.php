<?php

namespace App\Services\Businesses;

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Create a business and make the creator its owner.
 */
class CreateBusiness
{
    /**
     * @param  array{type: string, name: string, rc_number?: string|null, tin?: string|null, is_professional_services: bool, financial_year_start_month: int}  $attributes
     */
    public function handle(User $owner, array $attributes): Business
    {
        return DB::transaction(function () use ($owner, $attributes): Business {
            $business = Business::create($attributes);

            $business->users()->attach($owner, ['role' => BusinessRole::Owner]);

            return $business;
        });
    }
}
