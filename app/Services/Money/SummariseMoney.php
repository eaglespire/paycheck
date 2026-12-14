<?php

namespace App\Services\Money;

use App\Enums\CategoryKind;
use App\Enums\TransactionDirection;
use App\Enums\UploadStatus;
use App\Enums\UploadType;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Transaction;
use App\Models\Upload;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Work out a business's money over one financial year, across all its
 * accounts, from the statements it has uploaded.
 *
 * Turnover is money in filed under an income category by a person, a rule
 * or matching. Money moved between the business's own accounts, reversals,
 * loans, owner money and AI suggestions nobody has accepted don't count.
 * Money in with no category yet is kept apart: it could be income.
 */
class SummariseMoney
{
    /**
     * How many months must have statements for every account before
     * turnover for the whole year is projected from them.
     */
    public const MonthsToProject = 3;

    /**
     * Summarise the financial year that starts in $year (the current one if
     * null, or if $year is outside the years there's anything to show).
     */
    public function handle(Business $business, ?int $year = null, ?CarbonImmutable $today = null): MoneySummary
    {
        $today = ($today ?? CarbonImmutable::now())->setTimezone(config()->string('app.display_timezone'))->startOfDay();
        $years = $this->years($business, $today);
        [$start, $end] = $business->financialYear(in_array($year, $years, true)
            ? $today->setDate((int) $year, $business->financial_year_start_month, 1)
            : $today);

        $months = $this->months($business, $start, $end, $today);
        $coverage = $this->coverage($business, $start, $end, $today);
        $tracksThreshold = $business->canClaimSmallCompanyExemption();
        $thresholdKobo = config()->integer('tax.small_company.turnover_threshold_kobo');

        $turnoverKobo = array_sum(array_column($months, 'incomeKobo'));
        $covered = $this->fullyCoveredMonths($months, $coverage);
        $averageKobo = count($covered) >= self::MonthsToProject
            ? intdiv(array_sum(array_column($covered, 'incomeKobo')), count($covered))
            : null;

        return new MoneySummary(
            business: $business,
            start: $start,
            end: $end,
            turnoverKobo: $turnoverKobo,
            uncategorisedInKobo: array_sum(array_column($months, 'uncategorisedInKobo')),
            months: $months,
            coverage: $coverage,
            coveredMonths: count($covered),
            projectedKobo: $tracksThreshold && $averageKobo !== null ? $averageKobo * 12 : null,
            passesThresholdIn: $tracksThreshold && $averageKobo !== null ? $this->passesIn($months, $end, $averageKobo, $turnoverKobo, $thresholdKobo) : null,
            thresholdKobo: $thresholdKobo,
            warningPercent: config()->integer('tax.small_company.warning_percent'),
            hasStatements: $this->hasStatements($business),
            years: $years,
        );
    }

    /**
     * The financial years there's anything to show for: from the one holding
     * the earliest row to the current one, newest first.
     *
     * @return list<int>
     */
    private function years(Business $business, CarbonImmutable $today): array
    {
        $current = $business->financialYear($today)[0]->year;
        $earliest = Transaction::query()->where('business_id', $business->id)->min('transacted_on');
        $first = $earliest === null ? $current : $business->financialYear(CarbonImmutable::parse($earliest))[0]->year;

        return range($current, min($first, $current));
    }

    /**
     * Each month's income, spending, money moved between own accounts and
     * money in that isn't categorised yet.
     *
     * @return list<array{start: CarbonImmutable, status: string, incomeKobo: int, spendingKobo: int, movedKobo: int, uncategorisedInKobo: int}>
     */
    private function months(Business $business, CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $today): array
    {
        $credit = TransactionDirection::Credit->value;
        $debit = TransactionDirection::Debit->value;

        $totals = Transaction::query()
            ->leftJoin('categories', 'categories.id', '=', 'transactions.category_id')
            ->where('transactions.business_id', $business->id)
            ->whereBetween('transactions.transacted_on', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('year(transactions.transacted_on) * 100 + month(transactions.transacted_on) as period')
            ->selectRaw('sum(case when transactions.direction = ? and categories.kind = ? then transactions.amount_kobo else 0 end) as income', [$credit, CategoryKind::Income->value])
            ->selectRaw('sum(case when transactions.direction = ? and categories.kind = ? then transactions.amount_kobo else 0 end) as spending', [$debit, CategoryKind::Expense->value])
            ->selectRaw('sum(case when transactions.direction = ? and transactions.matched_transaction_id is not null then transactions.amount_kobo else 0 end) as moved', [$credit])
            ->selectRaw('sum(case when transactions.direction = ? and transactions.category_id is null then transactions.amount_kobo else 0 end) as uncategorised_in', [$credit])
            ->groupBy('period')
            ->toBase()
            ->get()
            ->keyBy('period');

        return array_map(function (CarbonImmutable $month) use ($totals, $today): array {
            $row = $totals->get($month->year * 100 + $month->month);

            return [
                'start' => $month,
                'status' => $this->monthStatus($month, $today),
                'incomeKobo' => (int) ($row->income ?? 0),
                'spendingKobo' => (int) ($row->spending ?? 0),
                'movedKobo' => (int) ($row->moved ?? 0),
                'uncategorisedInKobo' => (int) ($row->uncategorised_in ?? 0),
            ];
        }, $this->monthStarts($start));
    }

    /**
     * Which days of each month each naira account has a statement for,
     * worked out from the periods printed on statements that were read.
     *
     * @return list<array{account: BankAccount, months: list<array{start: CarbonImmutable, status: string, gap: bool, daysCovered: int, days: int, upload: Upload|null}>}>
     */
    private function coverage(Business $business, CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $today): array
    {
        $accounts = $business->bankAccounts()->with('bank')->orderBy('id')->get()
            ->filter(fn (BankAccount $account): bool => $account->bank->supportsStatementImport())
            ->values();

        /** @var Collection<int, Collection<int, Upload>> $statements */
        $statements = Upload::query()
            ->where('business_id', $business->id)
            ->where('type', UploadType::BankStatement)
            ->whereIn('status', [UploadStatus::Completed, UploadStatus::NeedsReview])
            ->whereIn('bank_account_id', $accounts->modelKeys())
            ->whereNotNull('period_start')
            ->whereNotNull('period_end')
            ->whereDate('period_start', '<=', $end)
            ->whereDate('period_end', '>=', $start)
            ->orderBy('period_start')
            ->get()
            ->groupBy('bank_account_id');

        return array_values($accounts->map(fn (BankAccount $account): array => [
            'account' => $account,
            'months' => array_map(
                fn (CarbonImmutable $month): array => $this->cell($month, $statements->get($account->id, collect()), $today),
                $this->monthStarts($start),
            ),
        ])->all());
    }

    /**
     * How much of one month an account's statements cover, and the
     * statement that covers most of it.
     *
     * @param  Collection<int, Upload>  $statements
     * @return array{start: CarbonImmutable, status: string, gap: bool, daysCovered: int, days: int, upload: Upload|null}
     */
    private function cell(CarbonImmutable $month, Collection $statements, CarbonImmutable $today): array
    {
        $monthEnd = $month->endOfMonth()->startOfDay();
        $coveredDays = [];
        $upload = null;
        $mostDays = 0;

        foreach ($statements as $statement) {
            $from = max($month, CarbonImmutable::instance($statement->period_start)->startOfDay());
            $to = min($monthEnd, CarbonImmutable::instance($statement->period_end)->startOfDay());

            if ($from->isAfter($to)) {
                continue;
            }

            for ($day = $from->day; $day <= $to->day; $day++) {
                $coveredDays[$day] = true;
            }

            if ((int) $from->diffInDays($to) + 1 > $mostDays) {
                $mostDays = (int) $from->diffInDays($to) + 1;
                $upload = $statement;
            }
        }

        $days = $month->daysInMonth;
        $daysCovered = count($coveredDays);
        $isOver = $monthEnd->isBefore($today);

        $status = match (true) {
            $daysCovered === $days => 'full',
            $daysCovered > 0 => 'partial',
            $isOver => 'missing',
            default => 'upcoming',
        };

        return [
            'start' => $month,
            'status' => $status,
            'gap' => $isOver && $status !== 'full',
            'daysCovered' => $daysCovered,
            'days' => $days,
            'upload' => $upload,
        ];
    }

    /**
     * The months that are over and have statements for every account, which
     * the projection is based on.
     *
     * @param  list<array{start: CarbonImmutable, status: string, incomeKobo: int, spendingKobo: int, movedKobo: int, uncategorisedInKobo: int}>  $months
     * @param  list<array{account: BankAccount, months: list<array{start: CarbonImmutable, status: string, gap: bool, daysCovered: int, days: int, upload: Upload|null}>}>  $coverage
     * @return list<array{start: CarbonImmutable, status: string, incomeKobo: int, spendingKobo: int, movedKobo: int, uncategorisedInKobo: int}>
     */
    private function fullyCoveredMonths(array $months, array $coverage): array
    {
        if ($coverage === []) {
            return [];
        }

        return array_values(array_filter($months, function (array $month, int $index) use ($coverage): bool {
            if ($month['status'] !== 'past') {
                return false;
            }

            foreach ($coverage as $row) {
                if ($row['months'][$index]['status'] !== 'full') {
                    return false;
                }
            }

            return true;
        }, ARRAY_FILTER_USE_BOTH));
    }

    /**
     * The month turnover would pass the threshold if, from this month on,
     * each month brought in the average on top of turnover so far. Null if
     * it already has, the year is over, or it wouldn't pass this year.
     *
     * @param  list<array{start: CarbonImmutable, status: string, incomeKobo: int, spendingKobo: int, movedKobo: int, uncategorisedInKobo: int}>  $months
     */
    private function passesIn(array $months, CarbonImmutable $end, int $averageKobo, int $turnoverKobo, int $thresholdKobo): ?CarbonImmutable
    {
        $current = collect($months)->first(fn (array $month): bool => $month['status'] !== 'past');

        if ($current === null || $averageKobo <= 0 || $turnoverKobo > $thresholdKobo) {
            return null;
        }

        $passesIn = $current['start']->addMonths(intdiv($thresholdKobo - $turnoverKobo, $averageKobo));

        return $passesIn->isAfter($end) ? null : $passesIn;
    }

    private function hasStatements(Business $business): bool
    {
        return Upload::query()
            ->where('business_id', $business->id)
            ->where('type', UploadType::BankStatement)
            ->whereIn('status', [UploadStatus::Completed, UploadStatus::NeedsReview])
            ->exists();
    }

    private function monthStatus(CarbonImmutable $month, CarbonImmutable $today): string
    {
        return match (true) {
            $month->endOfMonth()->isBefore($today) => 'past',
            $month->isAfter($today) => 'future',
            default => 'current',
        };
    }

    /**
     * @return list<CarbonImmutable>
     */
    private function monthStarts(CarbonImmutable $start): array
    {
        return array_map(fn (int $offset): CarbonImmutable => $start->addMonths($offset), range(0, 11));
    }
}
