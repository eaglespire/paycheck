<?php

namespace App\Http\Resources\V1;

use App\Models\CategoryRule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A remembered rule: money moving in "direction" whose description contains
 * "phrase" is filed under the category.
 *
 * @mixin CategoryRule
 */
class CategoryRuleResource extends JsonResource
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
            'phrase' => $this->phrase,
            'direction' => $this->direction->value,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
