<?php

namespace App\Services\Statements;

use App\Enums\AuditEvent;
use App\Enums\TransactionDirection;
use App\Enums\TransactionSource;
use App\Models\Transaction;
use App\Models\Upload;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use App\Services\Categories\CategoriseByRules;
use App\Services\Transfers\MatchOwnTransfers;
use Illuminate\Support\Facades\DB;

/**
 * Add a row the AI missed to a statement, then check the statement again.
 * The row is saved as added by hand, and is paired with the other half of a
 * transfer between own accounts, or categorised by the rules, like any other.
 */
class AddStatementRow
{
    public function __construct(
        private MatchOwnTransfers $matchOwnTransfers,
        private CategoriseByRules $categoriseByRules,
        private RecheckStatement $recheckStatement,
        private RecordActivity $recordActivity,
    ) {}

    /**
     * @param  array{date: string, narration: string, reference: string|null, direction: TransactionDirection, amount_kobo: int, balance_after_kobo: int|null}  $details
     */
    public function handle(Upload $upload, array $details, User $actor): Transaction
    {
        return DB::transaction(function () use ($upload, $details, $actor): Transaction {
            $transaction = new Transaction([
                'bank_account_id' => $upload->bank_account_id,
                'upload_id' => $upload->id,
                'direction' => $details['direction'],
                'amount_kobo' => $details['amount_kobo'],
                'balance_after_kobo' => $details['balance_after_kobo'],
                'transacted_on' => $details['date'],
                'narration' => $details['narration'],
                'reference' => $details['reference'],
                'source' => TransactionSource::Manual,
            ]);
            $transaction->business_id = $upload->business_id;
            $transaction->save();

            $this->matchOwnTransfers->handle($upload->business, [$transaction]);
            $this->categoriseByRules->handle($upload->business, [$transaction->refresh()]);

            $this->recordActivity->handle(AuditEvent::TransactionAdded, $upload->business, $transaction, [
                'account' => $upload->bankAccount()->withTrashed()->first()?->auditLabel() ?? '',
                'date' => $transaction->transacted_on->toDateString(),
                'amount' => Transaction::formatNaira($transaction->amount_kobo),
            ], $actor);

            $this->recheckStatement->handle($upload);

            return $transaction->refresh();
        });
    }
}
