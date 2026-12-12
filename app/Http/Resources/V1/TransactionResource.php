<?php

namespace App\Http\Resources\V1;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Money that moved in or out of an account. The amount is always positive;
 * the direction ("credit" for money in, "debit" for money out) gives the sign.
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
        ];
    }
}
