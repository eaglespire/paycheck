<?php

namespace App\Services\Statements;

use App\Enums\AuditEvent;
use App\Enums\TransactionSource;
use App\Enums\UploadStatus;
use App\Exceptions\StatementUnreadable;
use App\Models\BankAccount;
use App\Models\Transaction;
use App\Models\Upload;
use App\Services\Activity\RecordActivity;
use App\Services\Categories\CategoriseByRules;
use App\Services\Categories\SuggestCategories;
use App\Services\Transfers\MatchOwnTransfers;
use App\Services\Transfers\UnpairTransfers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Read an uploaded statement and save its rows as transactions.
 *
 * The statement is marked Done only when every figure adds up and the
 * account number matches the chosen account; otherwise it's marked Needs
 * review, with what didn't match. Rows already saved from an overlapping
 * statement are skipped, but only when the running balance matches too,
 * because two genuine payments can share a date, amount and reference.
 *
 * Money moved to or from the business's other accounts is paired with the
 * other half and filed as a transfer between own accounts. The business's
 * rules then categorise what they can, and the AI suggests a category for
 * the rest. The suggestions are asked for outside the
 * database transaction and before the statement is marked read; if the AI
 * can't be reached, the rows are simply left without suggestions.
 *
 * Safe to run twice: a second run replaces the rows the first one saved.
 */
class ReadStatement
{
    public function __construct(
        private StatementReader $reader,
        private CategoriseByRules $categoriseByRules,
        private SuggestCategories $suggestCategories,
        private MatchOwnTransfers $matchOwnTransfers,
        private UnpairTransfers $unpairTransfers,
        private RecordActivity $recordActivity,
    ) {}

    public function handle(Upload $upload): void
    {
        $upload->forceFill(['status' => UploadStatus::Processing, 'failure_reason' => null])->save();

        try {
            $reading = $this->reader->read(Storage::disk($upload->disk)->get($upload->path) ?? '');
        } catch (StatementUnreadable $exception) {
            $this->markFailed($upload, $exception->getMessage());

            return;
        }

        $this->save($upload, $reading);
    }

    /**
     * Record that the statement couldn't be read, and why.
     */
    public function markFailed(Upload $upload, string $reason): void
    {
        DB::transaction(function () use ($upload, $reason): void {
            $upload->forceFill([
                'status' => UploadStatus::Failed,
                'failure_reason' => $reason,
                'processed_at' => now(),
            ])->save();

            $this->recordActivity->handle(AuditEvent::StatementReadFailed, $upload->business, $upload, [
                'account' => $upload->bankAccount?->auditLabel() ?? '',
            ]);
        });
    }

    /**
     * Save the rows and what the checks found.
     */
    private function save(Upload $upload, StatementReading $reading): void
    {
        $bankAccount = BankAccount::withTrashed()->findOrFail($upload->bank_account_id);
        $check = BalanceCheck::of($reading);
        $accountMatches = $this->accountNumberMatches($reading->accountNumber, $bankAccount->account_number);

        $saved = DB::transaction(function () use ($upload, $reading, $bankAccount): int {
            $this->unpairTransfers->handle($upload->transactions()->withTrashed()->get());
            $upload->transactions()->withTrashed()->forceDelete();

            $alreadySaved = $this->savedFingerprints($upload, $bankAccount, $reading);
            $saved = 0;

            foreach ($reading->lines as $line) {
                $transaction = new Transaction([
                    'bank_account_id' => $bankAccount->id,
                    'upload_id' => $upload->id,
                    'direction' => $line->direction,
                    'amount_kobo' => $line->amountKobo,
                    'balance_after_kobo' => $line->balanceAfterKobo,
                    'transacted_on' => $line->date,
                    'value_date' => $line->valueDate,
                    'narration' => $line->narration,
                    'reference' => $line->reference,
                    'source' => TransactionSource::Statement,
                ]);
                $transaction->business_id = $upload->business_id;

                if ($line->balanceAfterKobo !== null && isset($alreadySaved[$transaction->computeFingerprint()])) {
                    continue;
                }

                $transaction->save();
                $saved++;
            }

            $this->matchOwnTransfers->handle($upload->business, $upload->transactions()->get());
            $this->categoriseByRules->handle($upload->business, $upload->transactions()->get());

            return $saved;
        });

        try {
            $this->suggestCategories->handle($upload->business, $upload->transactions()->get());
        } catch (Throwable $exception) {
            report($exception);
        }

        DB::transaction(function () use ($upload, $reading, $bankAccount, $check, $accountMatches, $saved): void {
            $upload->forceFill([
                'status' => $check->passed() && $accountMatches !== false ? UploadStatus::Completed : UploadStatus::NeedsReview,
                'processed_at' => now(),
                'period_start' => $reading->periodStart ?? $reading->lines[0]->date ?? null,
                'period_end' => $reading->periodEnd ?? ($reading->lines === [] ? null : $reading->lines[array_key_last($reading->lines)]->date),
                'opening_balance_kobo' => $reading->openingBalanceKobo,
                'closing_balance_kobo' => $reading->closingBalanceKobo,
                'reading_summary' => [
                    'bank_name' => $reading->bankName,
                    'account_name' => $reading->accountName,
                    'account_number' => $reading->accountNumber,
                    'account_matches' => $accountMatches,
                    'rows' => count($reading->lines),
                    'saved' => $saved,
                    'skipped_duplicates' => count($reading->lines) - $saved,
                    'balance_check' => $check->toArray(),
                ],
                'ai_model' => $reading->model,
                'ai_input_tokens' => $reading->inputTokens,
                'ai_output_tokens' => $reading->outputTokens,
            ])->save();

            $this->recordActivity->handle(AuditEvent::StatementRead, $upload->business, $upload, [
                'account' => $bankAccount->auditLabel(),
                'rows' => $saved,
            ]);
        });
    }

    /**
     * Get the fingerprints of rows other statements already saved for the
     * account in this statement's dates.
     *
     * @return array<string, true>
     */
    private function savedFingerprints(Upload $upload, BankAccount $bankAccount, StatementReading $reading): array
    {
        if ($reading->lines === []) {
            return [];
        }

        $dates = array_map(fn (StatementLine $line): string => $line->date->toDateString(), $reading->lines);

        $fingerprints = [];

        $saved = Transaction::query()
            ->where('bank_account_id', $bankAccount->id)
            ->where(fn ($query) => $query->whereNull('upload_id')->orWhere('upload_id', '!=', $upload->id))
            ->whereBetween('transacted_on', [min($dates), max($dates)])
            ->pluck('fingerprint');

        foreach ($saved as $fingerprint) {
            $fingerprints[(string) $fingerprint] = true;
        }

        return $fingerprints;
    }

    /**
     * Compare the account number printed on the statement with the chosen
     * account's. Banks often hide the middle digits, like 012****789, so only
     * the digits shown are compared. Null when the statement shows too few.
     */
    private function accountNumberMatches(?string $printed, string $accountNumber): ?bool
    {
        if ($printed === null) {
            return null;
        }

        $printed = preg_replace('/[^0-9*xX]/', '', $printed) ?? '';

        if (preg_match('/^\d{10}$/', $printed) === 1) {
            return $printed === $accountNumber;
        }

        $visibleEnd = preg_match('/(\d+)$/', $printed, $matches) === 1 ? $matches[1] : '';

        return strlen($visibleEnd) >= 3 ? str_ends_with($accountNumber, $visibleEnd) : null;
    }
}
