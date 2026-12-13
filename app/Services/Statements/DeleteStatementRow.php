<?php

namespace App\Services\Statements;

use App\Enums\AuditEvent;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;

/**
 * Delete a row that isn't really on the statement, such as one the AI read
 * twice, then check the statement again. The row is soft deleted, so it can
 * be found in the records if it was deleted by mistake.
 */
class DeleteStatementRow
{
    public function __construct(
        private RecheckStatement $recheckStatement,
        private RecordActivity $recordActivity,
    ) {}

    public function handle(Transaction $transaction, User $actor): void
    {
        DB::transaction(function () use ($transaction, $actor): void {
            $transaction->delete();

            $this->recordActivity->handle(AuditEvent::TransactionDeleted, $transaction->business, $transaction, [
                'account' => $transaction->bankAccount()->withTrashed()->first()?->auditLabel() ?? '',
                'date' => $transaction->transacted_on->toDateString(),
                'amount' => Transaction::formatNaira($transaction->amount_kobo),
            ], $actor);

            if ($transaction->upload !== null) {
                $this->recheckStatement->handle($transaction->upload);
            }
        });
    }
}
