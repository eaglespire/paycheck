<?php

namespace App\Http\Resources\V1;

use App\Models\SubscriptionPayment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SubscriptionPayment
 */
class SubscriptionPaymentResource extends JsonResource
{
    /**
     * Transform the resource into an array. Amounts are in kobo.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->ulid,
            'reference' => $this->reference,
            'plan' => $this->plan->value,
            'plan_name' => $this->plan->label(),
            'amount_kobo' => $this->amount_kobo,
            'currency' => $this->currency,
            'purpose' => $this->purpose,
            'status' => $this->status,
            'card' => $this->card_last4 === null ? null : ['brand' => $this->card_brand, 'last4' => $this->card_last4],
            'paid_at' => $this->paid_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
