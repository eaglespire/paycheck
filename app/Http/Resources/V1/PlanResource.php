<?php

namespace App\Http\Resources\V1;

use App\Enums\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property SubscriptionPlan $resource
 */
class PlanResource extends JsonResource
{
    /**
     * Transform the resource into an array. Prices are in kobo.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->value,
            'name' => $this->resource->label(),
            'description' => $this->resource->description(),
            'amount_kobo' => $this->resource->chargeKobo(),
            'currency' => 'NGN',
            'interval' => 'monthly',
            'features' => $this->resource->features(),
        ];
    }
}
