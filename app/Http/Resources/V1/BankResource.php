<?php

namespace App\Http\Resources\V1;

use App\Models\Bank;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A bank, identified by its Paystack slug.
 *
 * @mixin Bank
 */
class BankResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->slug,
            'name' => $this->displayName(),
            'full_name' => $this->name,
            'code' => $this->code,
            'currency' => $this->currency,
            'logo_url' => $this->logoUrl(),
            'is_popular' => $this->isPopular(),
            'statement_import' => $this->supportsStatementImport(),
        ];
    }
}
