<?php

namespace App\Http\Resources\V1;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Subscription
 */
class SubscriptionResource extends JsonResource
{
    /**
     * Transform the resource into an array. Only the card's brand, last four
     * digits and expiry are ever shown.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->ulid,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'has_access' => $this->hasAccess(),
            'plan' => $this->plan === null ? null : new PlanResource($this->plan),
            'next_plan' => $this->next_plan === null ? null : new PlanResource($this->next_plan),
            'trial_ends_at' => $this->trial_ends_at?->toIso8601String(),
            'current_period_ends_at' => $this->current_period_ends_at?->toIso8601String(),
            'grace_ends_at' => $this->grace_ends_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'card' => $this->card_last4 === null ? null : [
                'brand' => $this->card_brand,
                'last4' => $this->card_last4,
                'expires' => $this->card_expires,
            ],
            'can' => [
                'check_out' => $this->canCheckOut(),
                'change_plan' => $this->canChangePlan(),
                'cancel' => $this->canCancel(),
                'resume' => $this->canResume(),
                'update_card' => $this->canUpdateCard(),
            ],
        ];
    }
}
