<?php

namespace App\Services\Money;

use App\Enums\AuditEvent;
use App\Enums\CategoryKind;
use App\Enums\TransactionDirection;
use App\Models\Business;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Write a financial year's year-end pack as an Excel file, for the business
 * or its accountant: a summary, totals by category, every row, the
 * transfers between the business's own accounts, and the statements still
 * missing. The figures come from the same MoneySummary as the Money page.
 *
 * Amounts are numbers in naira and dates are real dates, so they add up
 * and sort in Excel. An AI suggestion never fills the category column.
 */
class BuildYearEndPack
{
    private const MoneyFormat = '#,##0.00;-#,##0.00';

    private const DateFormat = 'd mmm yyyy';

    public function __construct(private RecordActivity $recordActivity) {}

    /**
     * Write the pack to a temporary file and record who downloaded it.
     *
     * @return array{path: string, filename: string}
     */
    public function handle(MoneySummary $summary, User $by): array
    {
        $path = tempnam(sys_get_temp_dir(), 'year-end-pack-').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);

        $this->summarySheet($writer, $summary, $by);
        $this->categorySheet($writer, $summary);
        $this->transactionSheet($writer, $summary);
        $this->transferSheet($writer, $summary);
        $this->missingSheet($writer, $summary);

        $writer->close();

        $this->recordActivity->handle(AuditEvent::YearEndPackExported, $summary->business, null, [
            'label' => $this->period($summary),
            'year' => $summary->year(),
        ], $by);

        return ['path' => $path, 'filename' => $this->filename($summary)];
    }

    private function summarySheet(Writer $writer, MoneySummary $summary, User $by): void
    {
        $sheet = $writer->getCurrentSheet();
        $sheet->setName(__('Summary'));
        $sheet->setColumnWidth(44, 1);
        $sheet->setColumnWidthForRange(20, 2, 5);

        $business = $summary->business;
        $now = CarbonImmutable::now(config()->string('app.display_timezone'));
        $totals = $summary->totals();

        $writer->addRow(Row::fromValues([$business->name], (new Style)->setFontBold()->setFontSize(14)));
        $writer->addRow(Row::fromValues([__('Year-end pack for :period', ['period' => $this->period($summary)])]));
        $writer->addRow(Row::fromValues([]));

        foreach ([
            [__('RC number'), $business->rc_number ?? '–'],
            [__('Tax ID (TIN)'), $business->tin ?? '–'],
            [__('Professional services'), $business->is_professional_services ? __('Yes') : __('No')],
            [__('Made on'), $now->translatedFormat('j M Y, g:ia')],
            [__('Made by'), $by->name],
        ] as [$label, $value]) {
            $writer->addRow(Row::fromValues([$label, $value]));
        }

        $writer->addRow(Row::fromValues([]));
        $writer->addRow($this->heading([__('Turnover')]));
        $writer->addRow($this->moneyRow(__('Turnover (money in filed under income)'), $summary->turnoverKobo, bold: true));

        if ($summary->tracksThreshold()) {
            $writer->addRow($this->moneyRow(__('Small-company threshold'), $summary->thresholdKobo));
            $writer->addRow(new Row([
                Cell::fromValue(__('Share of the threshold used')),
                Cell::fromValue(round($summary->percentUsed() / 100, 4), (new Style)->setFormat('0.0%')),
            ]));
            $writer->addRow(Row::fromValues([__('Status'), match (true) {
                $summary->hasPassedThreshold() => __('Over the threshold'),
                $summary->isNearThreshold() => __('Getting close: :percent% or more of the threshold', ['percent' => $summary->warningPercent]),
                default => __('Under the threshold'),
            }]));

            if ($summary->projectedKobo !== null) {
                $writer->addRow($this->moneyRow(__('Projected for the year (from :count months with statements for every account)', ['count' => $summary->coveredMonths]), $summary->projectedKobo));
                $writer->addRow(Row::fromValues([__('Would pass the threshold in'), $summary->passesThresholdIn?->translatedFormat('F Y') ?? '–']));
            } else {
                $writer->addRow(Row::fromValues([__('Projected for the year'), __('Needs :needed months with statements for every account (:count so far)', ['needed' => SummariseMoney::MonthsToProject, 'count' => $summary->coveredMonths])]));
            }
        } else {
            $writer->addRow(Row::fromValues([__('Small-company threshold'), __('Professional services firms can’t claim the small-company exemption.')]));
        }

        $writer->addRow($this->moneyRow(__('Money in not categorised yet'), $summary->uncategorisedInKobo));
        if ($summary->uncategorisedInKobo > 0) {
            $writer->addRow(Row::fromValues(['', __('Could be income. File these rows so turnover is complete.')], $this->muted()));
        }
        $writer->addRow($this->moneyRow(__('Spending (money out filed under expenses)'), $totals['spendingKobo']));
        $writer->addRow($this->moneyRow(__('Moved between your own accounts (left out)'), $totals['movedKobo']));
        $writer->addRow(Row::fromValues([__('Months missing or partly covered by a statement'), $summary->missingMonths() + $summary->partialMonths()]));

        $writer->addRow(Row::fromValues([]));
        $writer->addRow($this->heading([__('Month'), __('Income'), __('Spending'), __('Moved between accounts'), __('Not categorised (money in)')]));

        foreach ($summary->months as $month) {
            $writer->addRow(new Row([
                Cell::fromValue($month['start']->translatedFormat('M Y')),
                $this->money($month['incomeKobo']),
                $this->money($month['spendingKobo']),
                $this->money($month['movedKobo']),
                $this->money($month['uncategorisedInKobo']),
            ]));
        }

        $writer->addRow(new Row([
            Cell::fromValue(__('Total'), (new Style)->setFontBold()),
            $this->money($totals['incomeKobo'], bold: true),
            $this->money($totals['spendingKobo'], bold: true),
            $this->money($totals['movedKobo'], bold: true),
            $this->money($totals['uncategorisedInKobo'], bold: true),
        ]));

        $writer->addRow(Row::fromValues([]));
        foreach ([
            __('Turnover counts money in filed under an income category, across every account. Money moved between the business’s own accounts, reversals, loans, owner money and AI suggestions nobody accepted are left out.'),
            __('Worked out from the bank statements uploaded to :app. Missing statements mean turnover may be understated. This is not tax advice.', ['app' => config('app.name')]),
        ] as $note) {
            $writer->addRow(Row::fromValues([$note], $this->muted()));
        }
    }

    private function categorySheet(Writer $writer, MoneySummary $summary): void
    {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName(__('By category'));
        $sheet->setSheetView((new SheetView)->setFreezeRow(2));
        $sheet->setColumnWidth(30, 1);
        $sheet->setColumnWidth(14, 2);
        $sheet->setColumnWidthForRange(18, 3, 4);
        $sheet->setColumnWidth(10, 5);

        $writer->addRow($this->heading([__('Category'), __('Kind'), __('Money in'), __('Money out'), __('Rows')]));

        $credit = TransactionDirection::Credit->value;
        $totals = $this->rowsInYear($summary)
            ->toBase()
            ->groupBy('category_id')
            ->selectRaw('category_id')
            ->selectRaw('sum(case when direction = ? then amount_kobo else 0 end) as money_in', [$credit])
            ->selectRaw('sum(case when direction = ? then 0 else amount_kobo end) as money_out', [$credit])
            ->selectRaw('count(*) as row_count')
            ->get()
            ->keyBy(fn (object $row): string => (string) ($row->category_id ?? 'none'));

        $kinds = array_flip(array_map(fn (CategoryKind $kind): string => $kind->value, CategoryKind::cases()));
        $categories = Category::query()
            ->whereIn('id', $totals->keys()->reject(fn (string $key): bool => $key === 'none')->all())
            ->get()
            ->sortBy(fn (Category $category): string => $kinds[$category->kind->value].'|'.mb_strtolower($category->name));

        $lines = $categories->map(fn (Category $category): array => [$category->name, $category->kind->label(), $totals[(string) $category->id]])->values()->all();
        if ($totals->has('none')) {
            $lines[] = [__('Not categorised'), '–', $totals['none']];
        }

        foreach ($lines as [$name, $kind, $row]) {
            $writer->addRow(new Row([
                Cell::fromValue($name),
                Cell::fromValue($kind),
                $this->money((int) $row->money_in),
                $this->money((int) $row->money_out),
                Cell::fromValue((int) $row->row_count),
            ]));
        }

        $writer->addRow(new Row([
            Cell::fromValue(__('Total'), (new Style)->setFontBold()),
            Cell::fromValue(''),
            $this->money((int) $totals->sum('money_in'), bold: true),
            $this->money((int) $totals->sum('money_out'), bold: true),
            Cell::fromValue((int) $totals->sum('row_count'), (new Style)->setFontBold()),
        ]));
    }

    private function transactionSheet(Writer $writer, MoneySummary $summary): void
    {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName(__('Transactions'));
        $sheet->setSheetView((new SheetView)->setFreezeRow(2));
        foreach ([13, 13, 22, 48, 20, 16, 16, 16, 24, 12, 20, 34, 30, 11, 26] as $index => $width) {
            $sheet->setColumnWidth($width, $index + 1);
        }

        $writer->addRow($this->heading([
            __('Date'), __('Value date'), __('Account'), __('Description'), __('Reference'),
            __('Money in'), __('Money out'), __('Balance'), __('Category'), __('Kind'), __('Filed'),
            __('Other half of transfer'), __('Statement'), __('Corrected'), __('AI suggestion (not accepted)'),
        ]));

        $rows = $this->rowsInYear($summary)
            ->with([
                'category',
                'suggestedCategory',
                'upload' => fn ($query) => $query->withTrashed(),
                'bankAccount' => fn ($query) => $query->withTrashed()->with('bank'),
                'matchedTransaction.bankAccount' => fn ($query) => $query->withTrashed()->with('bank'),
            ])
            ->orderBy('transacted_on')
            ->orderBy('bank_account_id')
            ->orderBy('id');

        foreach ($rows->lazy(1000) as $transaction) {
            $isCredit = $transaction->direction === TransactionDirection::Credit;
            $other = $transaction->matchedTransaction;

            $writer->addRow(new Row([
                $this->date($transaction->transacted_on),
                $transaction->value_date === null ? Cell::fromValue('') : $this->date($transaction->value_date),
                Cell::fromValue($transaction->bankAccount->auditLabel()),
                Cell::fromValue($transaction->narration),
                Cell::fromValue($transaction->reference ?? ''),
                $isCredit ? $this->money($transaction->amount_kobo) : Cell::fromValue(''),
                $isCredit ? Cell::fromValue('') : $this->money($transaction->amount_kobo),
                $transaction->balance_after_kobo === null ? Cell::fromValue('') : $this->money($transaction->balance_after_kobo),
                Cell::fromValue($transaction->category->name ?? ''),
                Cell::fromValue($transaction->category?->kind->label() ?? ''),
                Cell::fromValue($transaction->category_source?->label() ?? ''),
                Cell::fromValue($other === null ? '' : $other->bankAccount->auditLabel().', '.$other->transacted_on->translatedFormat('j M Y')),
                Cell::fromValue($transaction->upload->original_name ?? __('Added by hand')),
                Cell::fromValue($transaction->corrected_at === null ? '' : __('Yes')),
                Cell::fromValue($transaction->category_id === null ? ($transaction->suggestedCategory->name ?? '') : ''),
            ]));
        }
    }

    private function transferSheet(Writer $writer, MoneySummary $summary): void
    {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName(__('Transfers between accounts'));
        $sheet->setSheetView((new SheetView)->setFreezeRow(2));
        foreach ([16, 22, 13, 44, 22, 13, 44] as $index => $width) {
            $sheet->setColumnWidth($width, $index + 1);
        }

        $writer->addRow($this->heading([__('Amount'), __('From account'), __('Left on'), __('Description (out)'), __('To account'), __('Arrived on'), __('Description (in)')]));

        $pairs = $this->rowsInYear($summary)
            ->where('direction', TransactionDirection::Debit)
            ->whereNotNull('matched_transaction_id')
            ->with([
                'bankAccount' => fn ($query) => $query->withTrashed()->with('bank'),
                'matchedTransaction.bankAccount' => fn ($query) => $query->withTrashed()->with('bank'),
            ])
            ->orderBy('transacted_on')
            ->orderBy('id');

        $written = 0;
        foreach ($pairs->lazy(1000) as $out) {
            $in = $out->matchedTransaction;
            if ($in === null) {
                continue;
            }

            $writer->addRow(new Row([
                $this->money($out->amount_kobo),
                Cell::fromValue($out->bankAccount->auditLabel()),
                $this->date($out->transacted_on),
                Cell::fromValue($out->narration),
                Cell::fromValue($in->bankAccount->auditLabel()),
                $this->date($in->transacted_on),
                Cell::fromValue($in->narration),
            ]));
            $written++;
        }

        if ($written === 0) {
            $writer->addRow(Row::fromValues([__('No money was paired as moved between your own accounts this year.')], $this->muted()));
        }
    }

    private function missingSheet(Writer $writer, MoneySummary $summary): void
    {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName(__('Missing statements'));
        $sheet->setSheetView((new SheetView)->setFreezeRow(2));
        foreach ([24, 14, 30, 36] as $index => $width) {
            $sheet->setColumnWidth($width, $index + 1);
        }

        $writer->addRow($this->heading([__('Account'), __('Month'), __('What’s there'), __('Upload a statement covering')]));

        $written = 0;
        foreach ($summary->coverage as $row) {
            foreach ($row['months'] as $cell) {
                if (! $cell['gap']) {
                    continue;
                }

                $writer->addRow(Row::fromValues([
                    $row['account']->auditLabel(),
                    $cell['start']->translatedFormat('M Y'),
                    $cell['status'] === 'partial'
                        ? __('Part of the month (:covered of :days days)', ['covered' => $cell['daysCovered'], 'days' => $cell['days']])
                        : __('No statement'),
                    $cell['start']->translatedFormat('j M Y').' – '.$cell['start']->endOfMonth()->translatedFormat('j M Y'),
                ]));
                $written++;
            }
        }

        if ($written === 0) {
            $writer->addRow(Row::fromValues([__('Every month that’s over has a statement for every account.')], $this->muted()));
        }
    }

    /**
     * Rows dated within the financial year, across all the business's accounts.
     *
     * @return Builder<Transaction>
     */
    private function rowsInYear(MoneySummary $summary): Builder
    {
        return Transaction::query()
            ->where('business_id', $summary->business->id)
            ->whereBetween('transacted_on', [$summary->start->toDateString(), $summary->end->toDateString()]);
    }

    /**
     * @param  list<string>  $titles
     */
    private function heading(array $titles): Row
    {
        return Row::fromValues($titles, (new Style)->setFontBold()->setBackgroundColor('F3F4F6'));
    }

    private function moneyRow(string $label, int $kobo, bool $bold = false): Row
    {
        return new Row([Cell::fromValue($label, $bold ? (new Style)->setFontBold() : null), $this->money($kobo, $bold)]);
    }

    private function money(int $kobo, bool $bold = false): Cell
    {
        $style = (new Style)->setFormat(self::MoneyFormat);

        return Cell::fromValue(round($kobo / 100, 2), $bold ? $style->setFontBold() : $style);
    }

    private function date(\DateTimeInterface $date): Cell
    {
        return Cell::fromValue(\DateTimeImmutable::createFromInterface($date), (new Style)->setFormat(self::DateFormat));
    }

    private function muted(): Style
    {
        return (new Style)->setFontColor('6B7280')->setFontItalic();
    }

    private function period(MoneySummary $summary): string
    {
        return $summary->start->translatedFormat('M Y').' – '.$summary->end->translatedFormat('M Y');
    }

    private function filename(MoneySummary $summary): string
    {
        $name = Str::of($summary->business->name)->replaceMatches('/[^\pL\pN &.,\'()-]+/u', '')->squish()->limit(60, '');

        return "{$name} - year-end pack - {$summary->start->translatedFormat('M Y')} to {$summary->end->translatedFormat('M Y')}.xlsx";
    }
}
