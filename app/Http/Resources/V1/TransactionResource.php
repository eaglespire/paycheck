<?php

namespace App\Http\Resources\V1;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Money that moved in or out of an account. The amount is always positive;
 * the direction ("credit" for money in, "debit" for money out) gives the sign.
 *
 * "category_source" says how it got its category: "manual" (a person chose
 * it), "rule" or "built_in" (filed automatically), "matched" (paired as a
 * transfer between own accounts), or null if it has none.
 * "suggested_category" is the AI's suggestion for a row with no category,
 * shown until someone confirms a category; it never counts on its own.
 * "corrected" is true once a person has corrected a detail the AI read.
 * "matched_transaction" is the id of the other half when the row is money
 * moved between the business's own accounts (category_source "matched").
 *
 * @mixin Transaction
 */
class TransactionResource extends JsonResource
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
            'date' => $this->transacted_on->toDateString(),
            'value_date' => $this->value_date?->toDateString(),
            'direction' => $this->direction->value,
            'amount_kobo' => $this->amount_kobo,
            'balance_after_kobo' => $this->balance_after_kobo,
            'narration' => $this->narration,
            'reference' => $this->reference,
            'source' => $this->source->value,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'category_source' => $this->category_source?->value,
            'suggested_category' => new CategoryResource($this->whenLoaded('suggestedCategory')),
            'corrected' => $this->corrected_at !== null,
            'matched_transaction' => $this->whenLoaded('matchedTransaction', fn (): ?string => $this->matchedTransaction?->ulid),
        ];
    }
}
