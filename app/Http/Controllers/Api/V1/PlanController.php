<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SubscriptionPlan;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\PlanResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PlanController extends Controller
{
    /**
     * List the plans a business can choose, cheapest first.
     */
    public function __invoke(): AnonymousResourceCollection
    {
        return PlanResource::collection(SubscriptionPlan::available());
    }
}
