<?php

use App\Enums\CategorySource;
use App\Enums\TransactionDirection;
use App\Enums\UploadStatus;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Transaction;
use App\Models\Upload;
use App\Services\Categories\SeedDefaultCategories;
use App\Services\Money\SummariseMoney;
use App\Services\Transfers\PairTransfer;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-07-15 10:00', 'Africa/Lagos'));

    $this->business = Business::factory()->create();
    app(SeedDefaultCategories::class)->handle($this->business);
    $this->gtbank = BankAccount::factory()->for($this->business)->create();
    $this->kuda = BankAccount::factory()->for($this->business)->create();

    $this->row = function (BankAccount $account, TransactionDirection $direction, int $naira, string $date, ?string $category = null, array $attributes = []): Transaction {
        return Transaction::factory()->for($account)->create([
            'direction' => $direction,
            'amount_kobo' => $naira * 100,
            'transacted_on' => $date,
            'category_id' => $category === null ? null : $account->business->categories()->where('name', $category)->value('id'),
            'category_source' => $category === null ? null : CategorySource::Manual,
            ...$attributes,
        ]);
    };

    $this->statement = fn (BankAccount $account, string $from, string $to, UploadStatus $status = UploadStatus::Completed): Upload => Upload::factory()->for($account->business)->create([
        'bank_account_id' => $account->id,
        'status' => $status,
        'period_start' => $from,
        'period_end' => $to,
    ]);

    $this->summarise = fn (?int $year = null) => app(SummariseMoney::class)->handle($this->business->fresh(), $year);
});

it('counts only money in filed under an income category as turnover', function () {
    $credit = TransactionDirection::Credit;
    ($this->row)($this->gtbank, $credit, 1_000_000, '2026-02-03', 'Sales');
    ($this->row)($this->kuda, $credit, 500_000, '2026-02-20', 'Other income', ['category_source' => CategorySource::Rule]);
    ($this->row)($this->gtbank, $credit, 200_000, '2026-02-21', attributes: ['suggested_category_id' => $this->business->categories()->where('name', 'Sales')->value('id')]);
    ($this->row)($this->gtbank, $credit, 5_000_000, '2026-02-22', 'Loans received');
    ($this->row)($this->gtbank, $credit, 30_000, '2026-02-23', 'Reversals & refunds');
    ($this->row)($this->gtbank, TransactionDirection::Debit, 300_000, '2026-02-24', 'Rent');
    app(PairTransfer::class)->handle($this->business, ($this->row)($this->gtbank, TransactionDirection::Debit, 2_000_000, '2026-03-02'), ($this->row)($this->kuda, $credit, 2_000_000, '2026-03-02'));
    ($this->row)($this->gtbank, $credit, 700_000, '2025-12-31', 'Sales');
    ($this->row)($this->gtbank, $credit, 800_000, '2026-02-25', 'Sales')->delete();
    ($this->row)(BankAccount::factory()->create(), $credit, 900_000, '2026-02-26', 'Sales');

    $summary = ($this->summarise)();

    expect($summary)
        ->turnoverKobo->toBe(1_500_000_00)
        ->uncategorisedInKobo->toBe(200_000_00)
        ->and($summary->months[1])->toMatchArray(['incomeKobo' => 1_500_000_00, 'spendingKobo' => 300_000_00, 'movedKobo' => 0, 'uncategorisedInKobo' => 200_000_00])
        ->and($summary->months[2])->toMatchArray(['incomeKobo' => 0, 'movedKobo' => 2_000_000_00, 'uncategorisedInKobo' => 0]);
});

it('follows the business’s financial year, and can show earlier ones', function () {
    $this->business->update(['financial_year_start_month' => 4]);
    ($this->row)($this->gtbank, TransactionDirection::Credit, 1_000_000, '2026-03-31', 'Sales');
    ($this->row)($this->gtbank, TransactionDirection::Credit, 400_000, '2026-04-01', 'Sales');

    $current = ($this->summarise)();

    expect($current->start->toDateString())->toBe('2026-04-01')
        ->and($current->end->toDateString())->toBe('2027-03-31')
        ->and($current->turnoverKobo)->toBe(400_000_00)
        ->and($current->years)->toBe([2026, 2025])
        ->and(($this->summarise)(2025)->turnoverKobo)->toBe(1_000_000_00)
        ->and(($this->summarise)(2019)->year())->toBe(2026);
});

it('shows which months each naira account has statements for', function () {
    ($this->statement)($this->gtbank, '2026-01-01', '2026-03-31');
    $april = ($this->statement)($this->gtbank, '2026-04-01', '2026-04-14');
    ($this->statement)($this->gtbank, '2026-05-01', '2026-05-31', UploadStatus::Failed);
    ($this->statement)($this->gtbank, '2026-07-01', '2026-07-10');
    ($this->statement)($this->kuda, '2025-12-01', '2026-06-30', UploadStatus::NeedsReview);
    BankAccount::factory()->for($this->business)->atBank(Bank::factory()->usd()->create())->create();

    $summary = ($this->summarise)();
    $gtbank = $summary->coverage[0]['months'];

    expect($summary->coverage)->toHaveCount(2)
        ->and(array_column($gtbank, 'status'))->toBe(['full', 'full', 'full', 'partial', 'missing', 'missing', 'partial', 'upcoming', 'upcoming', 'upcoming', 'upcoming', 'upcoming'])
        ->and(array_column($gtbank, 'gap'))->toBe([false, false, false, true, true, true, false, false, false, false, false, false])
        ->and($gtbank[3])->toMatchArray(['daysCovered' => 14, 'days' => 30])
        ->and($gtbank[3]['upload']->is($april))->toBeTrue()
        ->and(array_column($summary->coverage[1]['months'], 'status'))->toBe(['full', 'full', 'full', 'full', 'full', 'full', 'upcoming', 'upcoming', 'upcoming', 'upcoming', 'upcoming', 'upcoming'])
        ->and($summary)
        ->missingMonths()->toBe(2)
        ->partialMonths()->toBe(1)
        ->accountsWithGaps()->toBe(1)
        ->hasStatements->toBeTrue();
});

it('projects the year only once 3 months have statements for every account', function () {
    foreach (['01', '02', '03'] as $month) {
        ($this->row)($this->gtbank, TransactionDirection::Credit, 20_000_000, "2026-{$month}-10", 'Sales');
    }
    ($this->statement)($this->gtbank, '2026-01-01', '2026-06-30');
    ($this->statement)($this->kuda, '2026-01-01', '2026-02-28');

    expect(($this->summarise)())->coveredMonths->toBe(2)->projectedKobo->toBeNull()->passesThresholdIn->toBeNull();

    ($this->statement)($this->kuda, '2026-03-01', '2026-03-31');
    $summary = ($this->summarise)();

    expect($summary)
        ->coveredMonths->toBe(3)
        ->projectedKobo->toBe(240_000_000_00)
        // ₦60m so far, then ₦20m a month from July: past ₦100m in September.
        ->and($summary->passesThresholdIn->toDateString())->toBe('2026-09-01');

    $this->business->update(['is_professional_services' => true]);

    expect(($this->summarise)())->projectedKobo->toBeNull()->passesThresholdIn->toBeNull();
});

it('doesn’t name a month to pass the threshold when this year’s pace won’t get there', function () {
    foreach (['01', '02', '03'] as $month) {
        ($this->row)($this->gtbank, TransactionDirection::Credit, 10_000_000, "2026-{$month}-10", 'Sales');
    }
    ($this->statement)($this->gtbank, '2026-01-01', '2026-03-31');
    ($this->statement)($this->kuda, '2026-01-01', '2026-03-31');

    expect(($this->summarise)())
        ->projectedKobo->toBe(120_000_000_00)
        ->passesThresholdIn->toBeNull();
});

it('warns near the threshold and says when it’s passed', function (int $naira, bool $near, bool $passed) {
    ($this->row)($this->gtbank, TransactionDirection::Credit, $naira, '2026-03-10', 'Sales');

    expect(($this->summarise)())
        ->isNearThreshold()->toBe($near)
        ->hasPassedThreshold()->toBe($passed);

    $this->business->update(['is_professional_services' => true]);

    expect(($this->summarise)())
        ->isNearThreshold()->toBeFalse()
        ->hasPassedThreshold()->toBeFalse();
})->with([
    'under 80%' => [79_999_999, false, false],
    'at 80%' => [80_000_000, true, false],
    'at the threshold' => [100_000_000, true, false],
    'over it' => [100_000_001, false, true],
]);
