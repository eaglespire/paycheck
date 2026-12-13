<?php

namespace App\Services\Transfers;

use App\Models\Business;
use App\Models\Transaction;

/**
 * Find money moved between the business's own accounts among the given rows,
 * and pair each half with the other, wherever the other half was saved:
 * the same statement, an earlier one, or a statement of another account.
 *
 * Only clear matches are paired: each row must be the other's one sure
 * match (see TransferCandidates). Anything less certain is left for a
 * person to confirm on the statement page. Rows a person categorised are
 * never touched.
 */
class MatchOwnTransfers
{
    public function __construct(private PairTransfer $pairTransfer) {}

    /**
     * Pair what can be paired and return how many pairs were made.
     *
     * @param  iterable<Transaction>  $transactions
     */
    public function handle(Business $business, iterable $transactions): int
    {
        $transactions = collect($transactions)->sortBy(fn (Transaction $transaction): string => $transaction->transacted_on->toDateString().'|'.str_pad((string) $transaction->id, 20, '0', STR_PAD_LEFT));
        $candidates = TransferCandidates::around($business, $transactions);
        $paired = 0;

        foreach ($transactions as $transaction) {
            $row = $candidates->find($transaction->id);

            if ($row === null || $row->matched_transaction_id !== null) {
                continue;
            }

            $match = $candidates->sureMatch($row);

            if ($match === null || $candidates->sureMatch($match)?->id !== $row->id) {
                continue;
            }

            $this->pairTransfer->handle($business, $row, $match);
            $candidates->paired($row, $match);
            $paired++;
        }

        return $paired;
    }
}
