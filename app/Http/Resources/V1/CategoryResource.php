<?php

namespace App\Http\Resources\V1;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A business's category. "kind" says what it means for the books: income
 * (money in only), expense (money out only), transfer or financing (either).
 *
 * @mixin Category
 */
class CategoryResource extends JsonResource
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
            'name' => $this->name,
            'kind' => $this->kind->value,
            'archived' => $this->isArchived(),
            'transactions_count' => $this->whenCounted('transactions'),
        ];
    }
}
