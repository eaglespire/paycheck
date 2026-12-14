<?php

use App\Enums\AuditEvent;
use App\Enums\CategorySource;
use App\Enums\TransactionDirection;
use App\Enums\UploadStatus;
use App\Models\AuditLog;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Transaction;
use App\Models\Upload;
use App\Models\User;
use App\Services\Categories\SeedDefaultCategories;
use App\Services\Money\BuildYearEndPack;
use App\Services\Money\SummariseMoney;
use App\Services\Transfers\PairTransfer;
use Carbon\CarbonImmutable;
use OpenSpout\Reader\XLSX\Reader;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-07-15 10:00', 'Africa/Lagos'));

    $this->accountant = User::factory()->create(['name' => 'Chidi Eze']);
    $this->business = Business::factory()->create(['name' => 'Bola Bakes', 'rc_number' => 'RC 1234567']);
    app(SeedDefaultCategories::class)->handle($this->business);
    $this->gtbank = BankAccount::factory()->for($this->business)->atBank(Bank::factory()->slug('guaranty-trust-bank', 'Guaranty Trust Bank')->create())->create(['account_number' => '0123456789']);
    $this->kuda = BankAccount::factory()->for($this->business)->atBank(Bank::factory()->slug('kuda-bank', 'Kuda Bank')->create())->create(['account_number' => '2000000412']);
    $this->statement = Upload::factory()->for($this->business)->create(['bank_account_id' => $this->gtbank->id, 'status' => UploadStatus::Completed, 'period_start' => '2026-01-01', 'period_end' => '2026-06-30', 'original_name' => 'gtb-h1.pdf']);
    Upload::factory()->for($this->business)->create(['bank_account_id' => $this->kuda->id, 'status' => UploadStatus::Completed, 'period_start' => '2026-01-01', 'period_end' => '2026-03-31']);

    $this->row = fn (BankAccount $account, TransactionDirection $direction, int $naira, string $date, ?string $category = null, array $attributes = []): Transaction => Transaction::factory()->for($account)->create([
        'upload_id' => $account->is($this->gtbank) ? $this->statement->id : null,
        'direction' => $direction,
        'amount_kobo' => $naira * 100,
        'transacted_on' => $date,
        'category_id' => $category === null ? null : $this->business->categories()->where('name', $category)->value('id'),
        'category_source' => $category === null ? null : CategorySource::Manual,
        ...$attributes,
    ]);

    $this->build = function (): array {
        $pack = app(BuildYearEndPack::class)->handle(app(SummariseMoney::class)->handle($this->business->fresh()), $this->accountant);

        $reader = new Reader;
        $reader->open($pack['path']);
        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $sheets[$sheet->getName()][] = $row->toArray();
            }
        }
        $reader->close();
        unlink($pack['path']);

        return ['filename' => $pack['filename'], 'sheets' => $sheets];
    };

    // Finds the first row on a sheet that starts with the given value.
    $this->line = fn (array $rows, string $first): ?array => collect($rows)->first(fn (array $row): bool => ($row[0] ?? null) === $first);
});

it('writes the summary, totals by category, every row, the transfers and the missing statements', function () {
    $credit = TransactionDirection::Credit;
    ($this->row)($this->gtbank, $credit, 1_000_000, '2026-02-03', 'Sales', ['narration' => 'TRF FROM ADA OKAFOR']);
    ($this->row)($this->gtbank, $credit, 200_000, '2026-02-21', attributes: ['narration' => 'NIP FROM CHIOMA', 'suggested_category_id' => $this->business->categories()->where('name', 'Sales')->value('id')]);
    ($this->row)($this->gtbank, TransactionDirection::Debit, 300_000, '2026-02-24', 'Rent', ['category_source' => CategorySource::Rule]);
    app(PairTransfer::class)->handle(
        $this->business,
        ($this->row)($this->gtbank, TransactionDirection::Debit, 2_000_000, '2026-03-02', attributes: ['narration' => 'TRF TO KUDA']),
        ($this->row)($this->kuda, $credit, 2_000_000, '2026-03-03', attributes: ['narration' => 'TRF FROM GTB']),
    );
    ($this->row)($this->gtbank, $credit, 700_000, '2025-12-31', 'Sales');

    ['filename' => $filename, 'sheets' => $sheets] = ($this->build)();

    expect($filename)->toBe('Bola Bakes - year-end pack - Jan 2026 to Dec 2026.xlsx')
        ->and(array_keys($sheets))->toBe(['Summary', 'By category', 'Transactions', 'Transfers between accounts', 'Missing statements']);

    $summary = $sheets['Summary'];
    expect($summary[0])->toBe(['Bola Bakes'])
        ->and(($this->line)($summary, 'RC number'))->toBe(['RC number', 'RC 1234567'])
        ->and(($this->line)($summary, 'Made by'))->toBe(['Made by', 'Chidi Eze'])
        ->and(($this->line)($summary, 'Turnover (money in filed under income)')[1])->toEqual(1_000_000)
        ->and(($this->line)($summary, 'Share of the threshold used')[1])->toEqual(0.01)
        ->and(($this->line)($summary, 'Money in not categorised yet')[1])->toEqual(200_000)
        ->and(($this->line)($summary, 'Moved between your own accounts (left out)')[1])->toEqual(2_000_000)
        ->and(($this->line)($summary, 'Feb 2026'))->toEqual(['Feb 2026', 1_000_000, 300_000, 0, 200_000])
        ->and(($this->line)($summary, 'Total'))->toEqual(['Total', 1_000_000, 300_000, 2_000_000, 200_000]);

    $categories = $sheets['By category'];
    expect(($this->line)($categories, 'Sales'))->toEqual(['Sales', 'Income', 1_000_000, 0, 1])
        ->and(($this->line)($categories, 'Rent'))->toEqual(['Rent', 'Expense', 0, 300_000, 1])
        ->and(($this->line)($categories, 'Between own accounts'))->toEqual(['Between own accounts', 'Transfer', 2_000_000, 2_000_000, 2])
        ->and(($this->line)($categories, 'Not categorised'))->toEqual(['Not categorised', '–', 200_000, 0, 1]);

    $transactions = collect($sheets['Transactions'])->skip(1)->keyBy(3);
    expect($transactions)->toHaveCount(5)
        ->and($transactions['TRF FROM ADA OKAFOR'][0])->toBeInstanceOf(DateTimeImmutable::class)
        ->and($transactions['TRF FROM ADA OKAFOR'][0]->format('Y-m-d'))->toBe('2026-02-03')
        ->and(array_slice($transactions['TRF FROM ADA OKAFOR'], 5, 2))->toEqual([1_000_000, ''])
        ->and($transactions['TRF FROM ADA OKAFOR'][12])->toBe('gtb-h1.pdf')
        ->and(array_slice($transactions['NIP FROM CHIOMA'], 8, 3))->toBe(['', '', ''])
        ->and($transactions['NIP FROM CHIOMA'][14])->toBe('Sales')
        ->and($transactions['TRF TO KUDA'][11])->toBe('Kuda Bank ··0412, 3 Mar 2026')
        ->and($transactions['TRF TO KUDA'][10])->toBe('Paired as a transfer')
        ->and($transactions['TRF FROM GTB'][12])->toBe('Added by hand');

    expect($sheets['Transfers between accounts'])->toHaveCount(2)
        ->and($sheets['Transfers between accounts'][1][0])->toEqual(2_000_000)
        ->and(array_slice($sheets['Transfers between accounts'][1], 3, 2))->toBe(['TRF TO KUDA', 'Kuda Bank ··0412']);

    expect(array_map(fn (array $row) => array_slice($row, 0, 3), array_slice($sheets['Missing statements'], 1)))->toBe([
        ['Kuda Bank ··0412', 'Apr 2026', 'No statement'],
        ['Kuda Bank ··0412', 'May 2026', 'No statement'],
        ['Kuda Bank ··0412', 'Jun 2026', 'No statement'],
    ]);

    expect(AuditLog::where('event', AuditEvent::YearEndPackExported)->sole())
        ->business_id->toBe($this->business->id)
        ->actor_id->toBe($this->accountant->id);
});

it('leaves the threshold out for professional services firms, and says when nothing is missing', function () {
    $this->business->update(['is_professional_services' => true]);
    Upload::factory()->for($this->business)->create(['bank_account_id' => $this->kuda->id, 'status' => UploadStatus::Completed, 'period_start' => '2026-04-01', 'period_end' => '2026-06-30']);

    $sheets = ($this->build)()['sheets'];

    expect(($this->line)($sheets['Summary'], 'Small-company threshold'))->toBe(['Small-company threshold', 'Professional services firms can’t claim the small-company exemption.'])
        ->and(($this->line)($sheets['Summary'], 'Share of the threshold used'))->toBeNull()
        ->and($sheets['Missing statements'][1])->toBe(['Every month that’s over has a statement for every account.'])
        ->and($sheets['Transfers between accounts'][1])->toBe(['No money was paired as moved between your own accounts this year.']);
});
