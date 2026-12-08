<?php

namespace App\Http\Resources\V1;

use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A client business as its accounting practice sees it.
 *
 * @mixin Business
 */
class ClientResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $owner = $this->owner();
        $hasOwnPlan = $this->subscription?->hasAccess() ?? false;

        return [
            'id' => $this->ulid,
            'name' => $this->name,
            'rc_number' => $this->rc_number,
            'tin' => $this->tin,
            'owner' => $owner === null ? null : ['name' => $owner->name, 'email' => $owner->email],
            'has_access' => $this->hasActiveSubscription(),
            'paid_by' => match (true) {
                $hasOwnPlan => 'client',
                $this->isCoveredByPractice() => 'practice',
                default => null,
            },
            'linked_at' => $this->practice_linked_at?->toIso8601String(),
        ];
    }
}
