<?php

namespace App\Services\Statements;

use App\Enums\TransactionDirection;

/**
 * Checks that a statement's figures add up, which catches misread rows.
 *
 * Two checks: each row's printed balance must follow from the row before
 * it, and the opening balance plus money in, minus money out, must equal
 * the closing balance. A wrong row is reported once; the check carries on
 * from the balance printed on it, so one misread doesn't flag every row after.
 */
readonly class BalanceCheck
{
    /** Every figure adds up. */
    public const string Passed = 'passed';

    /** At least one figure doesn't add up. */
    public const string Failed = 'failed';

    /** The statement shows no balances to check against. */
    public const string Unchecked = 'unchecked';

    /** Mismatches kept for showing; a badly misread statement could have hundreds. */
    private const int MaxMismatches = 50;

    /**
     * @param  list<array{line: int, date: string, narration: string, expected_kobo: int, shown_kobo: int}>  $mismatches
     */
    public function __construct(
        public string $result,
        public int $creditsKobo,
        public int $debitsKobo,
        public ?bool $totalsAddUp,
        public ?int $expectedClosingKobo,
        public array $mismatches,
        public int $mismatchCount,
    ) {}

    /**
     * Check a reading.
     */
    public static function of(StatementReading $reading): self
    {
        return self::ofLines($reading->lines, $reading->openingBalanceKobo, $reading->closingBalanceKobo);
    }

    /**
     * Check rows, oldest first, against a statement's opening and closing balances.
     *
     * @param  list<StatementLine>  $lines
     */
    public static function ofLines(array $lines, ?int $openingBalanceKobo, ?int $closingBalanceKobo): self
    {
        $credits = 0;
        $debits = 0;
        $balance = $openingBalanceKobo;
        $mismatches = [];
        $mismatchCount = 0;
        $hasRunningBalances = false;

        foreach ($lines as $index => $line) {
            if ($line->direction === TransactionDirection::Credit) {
                $credits += $line->amountKobo;
            } else {
                $debits += $line->amountKobo;
            }

            if ($line->balanceAfterKobo === null) {
                $balance = $balance === null ? null : $balance + $line->signedAmountKobo();

                continue;
            }

            $hasRunningBalances = true;
            $expected = $balance === null ? null : $balance + $line->signedAmountKobo();

            if ($expected !== null && $expected !== $line->balanceAfterKobo) {
                $mismatchCount++;

                if (count($mismatches) < self::MaxMismatches) {
                    $mismatches[] = [
                        'line' => $index + 1,
                        'date' => $line->date->toDateString(),
                        'narration' => mb_substr($line->narration, 0, 120),
                        'expected_kobo' => $expected,
                        'shown_kobo' => $line->balanceAfterKobo,
                    ];
                }
            }

            $balance = $line->balanceAfterKobo;
        }

        $expectedClosing = $openingBalanceKobo === null ? null : $openingBalanceKobo + $credits - $debits;
        $totalsAddUp = $expectedClosing === null || $closingBalanceKobo === null
            ? null
            : $expectedClosing === $closingBalanceKobo;

        $result = match (true) {
            $mismatchCount > 0 || $totalsAddUp === false => self::Failed,
            $totalsAddUp === null && ! $hasRunningBalances => self::Unchecked,
            default => self::Passed,
        };

        return new self($result, $credits, $debits, $totalsAddUp, $expectedClosing, $mismatches, $mismatchCount);
    }

    /**
     * Determine whether every figure adds up.
     */
    public function passed(): bool
    {
        return $this->result === self::Passed;
    }

    /**
     * Get the check for saving with the upload.
     *
     * @return array{result: string, credits_kobo: int, debits_kobo: int, totals_add_up: bool|null, expected_closing_kobo: int|null, mismatches: list<array{line: int, date: string, narration: string, expected_kobo: int, shown_kobo: int}>, mismatch_count: int}
     */
    public function toArray(): array
    {
        return [
            'result' => $this->result,
            'credits_kobo' => $this->creditsKobo,
            'debits_kobo' => $this->debitsKobo,
            'totals_add_up' => $this->totalsAddUp,
            'expected_closing_kobo' => $this->expectedClosingKobo,
            'mismatches' => $this->mismatches,
            'mismatch_count' => $this->mismatchCount,
        ];
    }
}
