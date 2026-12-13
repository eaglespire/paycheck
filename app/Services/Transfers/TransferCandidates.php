<?php

namespace App\Services\Transfers;

use App\Enums\CategorySource;
use App\Models\Business;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Collection;

/**
 * The rows that could be the other half of a transfer between a business's
 * own accounts: the same amount, the other way, in a different account,
 * within a few working days, and not already paired or filed by a person.
 *
 * The rows are loaded once, around the rows being matched, and kept in step
 * as pairs are made, so matching a whole statement takes one query.
 */
class TransferCandidates
{
    /**
     * Calendar days either side of the rows to load. Wide enough for the
     * longest working-day window, with weekends.
     */
    private const int PaddingDays = 9;

    /**
     * @param  Collection<int, Transaction>  $pool
     */
    private function __construct(private Collection $pool) {}

    /**
     * Load the business's rows that could pair with any of the given rows.
     *
     * @param  iterable<Transaction>  $rows
     */
    public static function around(Business $business, iterable $rows): self
    {
        $rows = collect($rows);

        if ($rows->isEmpty()) {
            return new self(new Collection);
        }

        $dates = $rows->flatMap(fn (Transaction $row): array => array_filter([$row->transacted_on, $row->value_date]));

        $pool = Transaction::query()
            ->where('business_id', $business->id)
            ->whereIn('amount_kobo', $rows->pluck('amount_kobo')->unique()->values())
            ->whereNull('matched_transaction_id')
            ->where(fn ($query) => $query->whereNull('category_source')->orWhere('category_source', '!=', CategorySource::Manual->value))
            ->whereBetween('transacted_on', [
                $dates->min()->copy()->subDays(self::PaddingDays)->toDateString(),
                $dates->max()->copy()->addDays(self::PaddingDays)->toDateString(),
            ])
            ->with(['bankAccount' => fn ($query) => $query->withTrashed()->with('bank')])
            ->get();

        return new self($pool);
    }

    /**
     * Get the rows that could be the other half of this one, closest first.
     *
     * @return list<array{transaction: Transaction, gap: int}>
     */
    public function for(Transaction $row): array
    {
        $within = config()->integer('statements.transfers.within_working_days');
        $candidates = [];

        foreach ($this->pool as $other) {
            if ($other->id === $row->id
                || $other->matched_transaction_id !== null
                || $other->bank_account_id === $row->bank_account_id
                || $other->direction === $row->direction
                || $other->amount_kobo !== $row->amount_kobo) {
                continue;
            }

            $gap = self::gap($row, $other);

            if ($gap <= $within) {
                $candidates[] = ['transaction' => $other, 'gap' => $gap];
            }
        }

        usort($candidates, fn (array $a, array $b): int => [$a['gap'], $a['transaction']->id] <=> [$b['gap'], $b['transaction']->id]);

        return $candidates;
    }

    /**
     * Get the one row this one should be paired with without asking: the
     * closest within a working day when nothing else is as close, or the only
     * row at all within the wider window. Null when it isn't clear.
     */
    public function sureMatch(Transaction $row): ?Transaction
    {
        $candidates = $this->for($row);

        if ($candidates === []) {
            return null;
        }

        $closest = $candidates[0];

        if ($closest['gap'] <= config()->integer('statements.transfers.sure_within_working_days')) {
            $asClose = array_filter($candidates, fn (array $candidate): bool => $candidate['gap'] === $closest['gap']);

            return count($asClose) === 1 ? $closest['transaction'] : null;
        }

        return count($candidates) === 1 ? $closest['transaction'] : null;
    }

    /**
     * Get the loaded copy of a row, which is kept up to date as rows are paired.
     */
    public function find(int $id): ?Transaction
    {
        return $this->pool->firstWhere('id', $id);
    }

    /**
     * Note that two rows are now paired, so neither is offered again.
     */
    public function paired(Transaction $one, Transaction $other): void
    {
        $this->find($one->id)?->setAttribute('matched_transaction_id', $other->id);
        $this->find($other->id)?->setAttribute('matched_transaction_id', $one->id);
    }

    /**
     * Get the working days between two rows, using whichever of their
     * transaction and value dates are closest.
     */
    private static function gap(Transaction $one, Transaction $other): int
    {
        $gap = PHP_INT_MAX;

        foreach (array_filter([$one->transacted_on, $one->value_date]) as $date) {
            foreach (array_filter([$other->transacted_on, $other->value_date]) as $otherDate) {
                $gap = min($gap, WorkingDays::between($date, $otherDate));
            }
        }

        return $gap;
    }
}
