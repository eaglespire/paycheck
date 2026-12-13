<?php

namespace App\Services\Transfers;

use App\Enums\AuditEvent;
use App\Enums\CategorySource;
use App\Enums\TransactionDirection;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Undo the pairing of rows with the other half of a transfer between own
 * accounts. Both halves lose the "Between own accounts" category the
 * pairing gave them; a category a person chose is kept.
 *
 * Done whenever either half stops looking like a transfer: a person files it
 * under something else, corrects it, deletes it, or its statement is read
 * again or deleted. When a person says outright it isn't a transfer, it's logged.
 */
class UnpairTransfers
{
    public function __construct(private RecordActivity $recordActivity) {}

    /**
     * Unpair the rows and return how many pairs were undone.
     *
     * @param  iterable<Transaction>  $transactions
     */
    public function handle(iterable $transactions, ?User $actor = null): int
    {
        $given = collect($transactions)->keyBy('id');

        // Read the pairing from the database: the rows given may have been loaded before it.
        $partners = $given->isEmpty() ? collect() : Transaction::withTrashed()
            ->whereIn('id', $given->keys())
            ->whereNotNull('matched_transaction_id')
            ->pluck('matched_transaction_id', 'id');

        if ($partners->isEmpty()) {
            return 0;
        }

        $rows = $given->only($partners->keys()->all())->each(fn (Transaction $row) => $row->matched_transaction_id = $partners[$row->id]);
        $ids = $partners->keys()->merge($partners->values())->unique()->values();

        DB::transaction(function () use ($rows, $ids, $actor): void {
            if ($actor !== null) {
                $this->log($rows->values(), $actor);
            }

            Transaction::withTrashed()
                ->whereIn('id', $ids)
                ->where('category_source', CategorySource::Matched->value)
                ->update(['category_id' => null, 'category_source' => null]);

            Transaction::withTrashed()->whereIn('id', $ids)->update(['matched_transaction_id' => null]);

            $saved = Transaction::withTrashed()->whereIn('id', $rows->keys())->get()->keyBy('id');

            foreach ($rows as $row) {
                foreach (['matched_transaction_id', 'category_id', 'category_source'] as $attribute) {
                    $row->setAttribute($attribute, $saved[$row->id]->getAttribute($attribute))->syncOriginalAttribute($attribute);
                }

                $row->unsetRelation('category')->unsetRelation('matchedTransaction');
            }
        });

        return intdiv($ids->count(), 2);
    }

    /**
     * Log each pair a person said isn't a transfer, once per pair.
     *
     * @param  Collection<int, Transaction>  $rows
     */
    private function log(Collection $rows, User $actor): void
    {
        $logged = [];

        foreach ($rows as $row) {
            $partner = Transaction::withTrashed()->find($row->matched_transaction_id);
            $key = min($row->id, (int) $row->matched_transaction_id);

            if ($partner === null || isset($logged[$key])) {
                continue;
            }

            [$out, $in] = $row->direction === TransactionDirection::Debit ? [$row, $partner] : [$partner, $row];

            $this->recordActivity->handle(AuditEvent::TransferUnmatched, $row->business, $out, PairTransfer::auditProperties($out, $in), $actor);
            $logged[$key] = true;
        }
    }
}
