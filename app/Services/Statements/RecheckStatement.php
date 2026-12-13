<?php

namespace App\Services\Statements;

use App\Enums\UploadStatus;
use App\Models\Transaction;
use App\Models\Upload;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Run the balance check again on a statement's saved rows, after a person
 * corrected, added or deleted one, and mark it Done or Needs review.
 *
 * Rows skipped because another statement had already saved them still
 * belong in the running balance, so when there were any, the check covers
 * all of the account's rows in the statement's dates.
 */
class RecheckStatement
{
    public function handle(Upload $upload): BalanceCheck
    {
        $lines = [];
        foreach ($this->rows($upload) as $transaction) {
            $lines[] = new StatementLine(
                date: CarbonImmutable::parse($transaction->transacted_on),
                valueDate: $transaction->value_date === null ? null : CarbonImmutable::parse($transaction->value_date),
                narration: $transaction->narration,
                reference: $transaction->reference,
                direction: $transaction->direction,
                amountKobo: $transaction->amount_kobo,
                balanceAfterKobo: $transaction->balance_after_kobo,
            );
        }

        $check = BalanceCheck::ofLines($lines, $upload->opening_balance_kobo, $upload->closing_balance_kobo);

        $summary = $upload->reading_summary ?? [];
        $summary['balance_check'] = $check->toArray();
        $summary['saved'] = $upload->transactions()->count();

        $upload->forceFill([
            'status' => $check->passed() && ($summary['account_matches'] ?? null) !== false ? UploadStatus::Completed : UploadStatus::NeedsReview,
            'reading_summary' => $summary,
        ])->save();

        return $check;
    }

    /**
     * The rows to check, oldest first.
     *
     * @return Collection<int, Transaction>
     */
    private function rows(Upload $upload): Collection
    {
        $includesOtherStatements = (int) $upload->summary('skipped_duplicates') > 0
            && $upload->period_start !== null
            && $upload->period_end !== null;

        $query = $includesOtherStatements
            ? Transaction::query()
                ->where('bank_account_id', $upload->bank_account_id)
                ->whereBetween('transacted_on', [$upload->period_start->toDateString(), $upload->period_end->toDateString()])
            : $upload->transactions();

        return $query->orderBy('transacted_on')->orderBy('id')->get();
    }
}
