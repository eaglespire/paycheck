<?php

namespace App\Http\Resources\V1;

use App\Services\Money\MoneySummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A financial year's money across all the business's accounts. Amounts are
 * in kobo, months are "YYYY-MM", and `turnover_kobo` counts only money in
 * filed under an income category.
 *
 * @property MoneySummary $resource
 */
class MoneySummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $summary = $this->resource;

        return [
            'year' => $summary->year(),
            'starts_on' => $summary->start->toDateString(),
            'ends_on' => $summary->end->toDateString(),
            'years' => $summary->years,
            'has_statements' => $summary->hasStatements,
            'turnover_kobo' => $summary->turnoverKobo,
            'uncategorised_in_kobo' => $summary->uncategorisedInKobo,
            'threshold' => $summary->tracksThreshold() ? [
                'amount_kobo' => $summary->thresholdKobo,
                'percent_used' => round($summary->percentUsed(), 1),
                'warning_percent' => $summary->warningPercent,
                'near' => $summary->isNearThreshold(),
                'passed' => $summary->hasPassedThreshold(),
            ] : null,
            'projection' => $summary->projectedKobo === null ? null : [
                'amount_kobo' => $summary->projectedKobo,
                'passes_threshold_in' => $summary->passesThresholdIn?->format('Y-m'),
                'based_on_months' => $summary->coveredMonths,
            ],
            'months' => array_map(fn (array $month): array => [
                'month' => $month['start']->format('Y-m'),
                'status' => $month['status'],
                'income_kobo' => $month['incomeKobo'],
                'spending_kobo' => $month['spendingKobo'],
                'moved_between_accounts_kobo' => $month['movedKobo'],
                'uncategorised_in_kobo' => $month['uncategorisedInKobo'],
            ], $summary->months),
            'coverage' => array_map(fn (array $row): array => [
                'bank_account' => $row['account']->ulid,
                'months' => array_map(fn (array $cell): array => [
                    'month' => $cell['start']->format('Y-m'),
                    'status' => $cell['status'],
                    'gap' => $cell['gap'],
                    'days_covered' => $cell['daysCovered'],
                    'days' => $cell['days'],
                    'statement' => $cell['upload']?->ulid,
                ], $row['months']),
            ], $summary->coverage),
        ];
    }
}
