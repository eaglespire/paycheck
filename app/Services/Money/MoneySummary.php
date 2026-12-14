<?php

namespace App\Services\Money;

use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Upload;
use Carbon\CarbonImmutable;

/**
 * A business's money over one financial year, across all its accounts:
 * turnover against the small-company threshold, month by month figures,
 * and which months each account has statements for.
 *
 * Month statuses: "past", "current" or "future". Coverage statuses: "full"
 * and "partial" (a statement covers all or some of the month), "missing"
 * (a month that's over with no statement) and "upcoming" (this month or a
 * later one, with nothing yet). A gap is a month that's over and is missing
 * or only partly covered: turnover for it may be understated.
 */
final readonly class MoneySummary
{
    /**
     * @param  list<array{start: CarbonImmutable, status: string, incomeKobo: int, spendingKobo: int, movedKobo: int, uncategorisedInKobo: int}>  $months
     * @param  list<array{account: BankAccount, months: list<array{start: CarbonImmutable, status: string, gap: bool, daysCovered: int, days: int, upload: Upload|null}>}>  $coverage
     * @param  list<int>  $years  the first calendar year of each financial year that can be shown, newest first
     */
    public function __construct(
        public Business $business,
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public int $turnoverKobo,
        public int $uncategorisedInKobo,
        public array $months,
        public array $coverage,
        public int $coveredMonths,
        public ?int $projectedKobo,
        public ?CarbonImmutable $passesThresholdIn,
        public int $thresholdKobo,
        public int $warningPercent,
        public bool $hasStatements,
        public array $years,
    ) {}

    /**
     * The year's totals of each month-by-month figure.
     *
     * @return array{incomeKobo: int, spendingKobo: int, movedKobo: int, uncategorisedInKobo: int}
     */
    public function totals(): array
    {
        $totals = ['incomeKobo' => 0, 'spendingKobo' => 0, 'movedKobo' => 0, 'uncategorisedInKobo' => 0];

        foreach ($this->months as $month) {
            $totals['incomeKobo'] += $month['incomeKobo'];
            $totals['spendingKobo'] += $month['spendingKobo'];
            $totals['movedKobo'] += $month['movedKobo'];
            $totals['uncategorisedInKobo'] += $month['uncategorisedInKobo'];
        }

        return $totals;
    }

    /**
     * The first calendar year of this financial year, as used in links.
     */
    public function year(): int
    {
        return $this->start->year;
    }

    /**
     * Whether the business can claim the small-company exemption at all.
     * Professional services firms can't, so they have no threshold to watch.
     */
    public function tracksThreshold(): bool
    {
        return $this->business->canClaimSmallCompanyExemption();
    }

    /**
     * Turnover as a share of the threshold, from 0 to 100.
     */
    public function percentUsed(): float
    {
        return $this->thresholdKobo > 0 ? min(100, $this->turnoverKobo / $this->thresholdKobo * 100) : 0;
    }

    /**
     * Money in that isn't categorised yet, as a share of the threshold on top
     * of turnover, so the two strips together never pass 100.
     */
    public function percentUncategorised(): float
    {
        return $this->thresholdKobo > 0 ? min(100 - $this->percentUsed(), $this->uncategorisedInKobo / $this->thresholdKobo * 100) : 0;
    }

    public function hasPassedThreshold(): bool
    {
        return $this->tracksThreshold() && $this->turnoverKobo > $this->thresholdKobo;
    }

    public function isNearThreshold(): bool
    {
        return $this->tracksThreshold() && ! $this->hasPassedThreshold() && $this->percentUsed() >= $this->warningPercent;
    }

    /**
     * How many months that are over have no statement, across all accounts.
     */
    public function missingMonths(): int
    {
        return count(array_filter($this->cells(), fn (array $cell): bool => $cell['status'] === 'missing'));
    }

    /**
     * How many months that are over are only partly covered by a statement.
     */
    public function partialMonths(): int
    {
        return count(array_filter($this->cells(), fn (array $cell): bool => $cell['gap'] && $cell['status'] === 'partial'));
    }

    /**
     * How many accounts have a month that's over with no statement, or only part of one.
     */
    public function accountsWithGaps(): int
    {
        return count(array_filter($this->coverage, fn (array $row): bool => array_filter($row['months'], fn (array $cell): bool => $cell['gap']) !== []));
    }

    /**
     * @return list<array{start: CarbonImmutable, status: string, gap: bool, daysCovered: int, days: int, upload: Upload|null}>
     */
    private function cells(): array
    {
        return array_merge(...array_column($this->coverage, 'months'));
    }
}
