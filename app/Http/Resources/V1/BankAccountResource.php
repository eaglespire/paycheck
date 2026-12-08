<?php

namespace App\Http\Resources\V1;

use App\Models\BankAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BankAccount
 */
class BankAccountResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->ulid,
            'bank' => new BankResource($this->bank),
            'account_name' => $this->account_name,
            'verified_account_name' => $this->verified_account_name,
            'name_verified_at' => $this->name_verified_at?->toIso8601String(),
            'account_number' => $this->account_number,
            'currency' => $this->currency,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
