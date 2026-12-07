<?php

namespace App\Http\Resources\V1;

use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Business
 */
class BusinessResource extends JsonResource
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
            'type' => $this->type->value,
            'name' => $this->name,
            'rc_number' => $this->rc_number,
            'tin' => $this->tin,
            'is_professional_services' => $this->is_professional_services,
            'financial_year_start_month' => $this->financial_year_start_month,
            'role' => $this->whenPivotLoadedAs('membership', 'business_user', fn () => $this->membership?->role->value),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
