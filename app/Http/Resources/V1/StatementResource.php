<?php

namespace App\Http\Resources\V1;

use App\Models\Upload;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An uploaded bank statement and what reading it found. Money is in kobo.
 *
 * @mixin Upload
 */
class StatementResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $summary = $this->reading_summary;

        return [
            'id' => $this->ulid,
            'bank_account_id' => $this->whenLoaded('bankAccount', fn () => $this->bankAccount?->ulid),
            'file_name' => $this->original_name,
            'size_bytes' => $this->size_bytes,
            'status' => $this->status->value,
            'failure_reason' => $this->failure_reason,
            'period_start' => $this->period_start?->toDateString(),
            'period_end' => $this->period_end?->toDateString(),
            'opening_balance_kobo' => $this->opening_balance_kobo,
            'closing_balance_kobo' => $this->closing_balance_kobo,
            'reading' => $summary === null ? null : [
                'bank_name' => $summary['bank_name'] ?? null,
                'account_number' => $summary['account_number'] ?? null,
                'account_matches' => $summary['account_matches'] ?? null,
                'rows' => $summary['rows'] ?? 0,
                'saved' => $summary['saved'] ?? 0,
                'skipped_duplicates' => $summary['skipped_duplicates'] ?? 0,
                'balance_check' => $summary['balance_check'] ?? null,
            ],
            'uploaded_by' => $this->whenLoaded('uploader', fn () => $this->uploader === null ? null : ['name' => $this->uploader->name]),
            'processed_at' => $this->processed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
