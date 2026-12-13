<?php

namespace App\Services\Statements;

use App\Enums\AuditEvent;
use App\Enums\TransactionDirection;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use App\Services\Transfers\MatchOwnTransfers;
use App\Services\Transfers\UnpairTransfers;
use Illuminate\Support\Facades\DB;

/**
 * Correct a row the AI misread, then check the statement again.
 *
 * The row is marked as corrected and the old and new values go into the
 * activity log. If money in becomes money out (or the other way), a
 * category that no longer fits is taken off, and a new description or
 * direction drops the AI's suggestion, which was made for the old one.
 *
 * A new amount, direction or date can make a row stop (or start) looking
 * like half of a transfer between own accounts, so the row is unpaired and
 * matched again.
 */
class CorrectTransaction
{
    /** The details a person can correct, by the name they're given in. */
    private const array Fields = [
        'date' => 'transacted_on',
        'narration' => 'narration',
        'reference' => 'reference',
        'direction' => 'direction',
        'amount_kobo' => 'amount_kobo',
        'balance_after_kobo' => 'balance_after_kobo',
    ];

    public function __construct(
        private RecheckStatement $recheckStatement,
        private UnpairTransfers $unpairTransfers,
        private MatchOwnTransfers $matchOwnTransfers,
        private RecordActivity $recordActivity,
    ) {}

    /**
     * @param  array{date?: string, narration?: string, reference?: string|null, direction?: TransactionDirection, amount_kobo?: int, balance_after_kobo?: int|null}  $details
     */
    public function handle(Transaction $transaction, array $details, User $actor): Transaction
    {
        $changes = [];

        foreach (self::Fields as $field => $attribute) {
            if (! array_key_exists($field, $details)) {
                continue;
            }

            $from = $this->comparable($transaction->getAttribute($attribute));
            $to = $this->comparable($details[$field]);

            if ($from !== $to) {
                $changes[$field] = ['from' => $from, 'to' => $to];
                $transaction->setAttribute($attribute, $details[$field]);
            }
        }

        if ($changes === []) {
            return $transaction;
        }

        DB::transaction(function () use ($transaction, $changes, $actor): void {
            $movesMoney = isset($changes['amount_kobo']) || isset($changes['direction']) || isset($changes['date']);

            if ($movesMoney) {
                $this->unpairTransfers->handle([$transaction]);
            }

            $category = $transaction->category;
            if ($category !== null && ! $category->fits($transaction->direction)) {
                $transaction->category_id = null;
                $transaction->category_source = null;
            }

            if (isset($changes['narration']) || isset($changes['direction'])) {
                $transaction->suggested_category_id = null;
            }

            $transaction->forceFill(['corrected_at' => now()])->save();

            if ($movesMoney && $this->matchOwnTransfers->handle($transaction->business, [$transaction]) > 0) {
                $transaction->refresh();
            }

            $this->recordActivity->handle(AuditEvent::TransactionCorrected, $transaction->business, $transaction, [
                'account' => $transaction->bankAccount()->withTrashed()->first()?->auditLabel() ?? '',
                'date' => $transaction->transacted_on->toDateString(),
                'changes' => $changes,
            ], $actor);

            if ($transaction->upload !== null) {
                $this->recheckStatement->handle($transaction->upload);
            }
        });

        return $transaction;
    }

    /**
     * A value in a form that can be compared and logged.
     */
    private function comparable(mixed $value): string|int|null
    {
        return match (true) {
            $value instanceof TransactionDirection => $value->value,
            $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
            is_int($value), is_string($value), $value === null => $value,
            default => (string) $value,
        };
    }
}
