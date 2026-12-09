<?php

namespace App\Http\Resources\V1;

use App\Models\PracticeLinkRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PracticeLinkRequest
 */
class LinkRequestResource extends JsonResource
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
            'email' => $this->email,
            'status' => $this->displayStatus(),
            'requested_by' => $this->requester ? ['name' => $this->requester->name] : null,
            'expires_at' => $this->expires_at->toIso8601String(),
            'responded_at' => $this->responded_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
