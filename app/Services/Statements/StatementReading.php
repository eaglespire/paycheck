<?php

namespace App\Services\Statements;

use App\Enums\TransactionDirection;
use App\Exceptions\StatementUnreadable;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * What was read from a bank statement, with amounts already in kobo.
 *
 * Whatever reads the statement hands back plain values in the shape of
 * {@see self::fromArray()}. Turning them into kobo and dates happens here,
 * in our own code, and anything that doesn't make sense is rejected.
 */
readonly class StatementReading
{
    /**
     * @param  list<StatementLine>  $lines  Oldest first.
     */
    public function __construct(
        public ?string $bankName,
        public ?string $accountNumber,
        public ?string $accountName,
        public ?CarbonImmutable $periodStart,
        public ?CarbonImmutable $periodEnd,
        public ?int $openingBalanceKobo,
        public ?int $closingBalanceKobo,
        public array $lines,
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
    ) {}

    /**
     * Build a reading from the reader's raw answer.
     *
     * @param  array<string, mixed>  $data  See {@see AnthropicStatementReader::schema()}.
     *
     * @throws StatementUnreadable
     */
    public static function fromArray(array $data, string $model, int $inputTokens = 0, int $outputTokens = 0): self
    {
        if (($data['is_bank_statement'] ?? false) !== true) {
            throw StatementUnreadable::notAStatement();
        }

        $currency = strtoupper(trim(self::text($data['currency'] ?? null) ?? ''));
        if (! in_array($currency, ['', 'NGN', 'NAIRA', '₦', 'N'], true)) {
            throw StatementUnreadable::notNaira($currency);
        }

        $rows = $data['transactions'] ?? null;
        if (! is_array($rows)) {
            throw StatementUnreadable::unclear();
        }

        $lines = array_map(self::line(...), array_values($rows));

        // Some banks list the newest first. The balance check needs the oldest first.
        if (count($lines) > 1 && $lines[0]->date->isAfter($lines[array_key_last($lines)]->date)) {
            $lines = array_reverse($lines);
        }

        return new self(
            bankName: self::text($data['bank_name'] ?? null),
            accountNumber: self::text($data['account_number'] ?? null),
            accountName: self::text($data['account_name'] ?? null),
            periodStart: self::date($data['period_start'] ?? null),
            periodEnd: self::date($data['period_end'] ?? null),
            openingBalanceKobo: self::kobo($data['opening_balance'] ?? null),
            closingBalanceKobo: self::kobo($data['closing_balance'] ?? null),
            lines: $lines,
            model: $model,
            inputTokens: $inputTokens,
            outputTokens: $outputTokens,
        );
    }

    /**
     * Turn an amount as written on a statement, like "12,500.00", "-3,000.50",
     * "(3,000.50)" or "3,000.50 DR", into kobo. Null when there is no amount.
     *
     * @throws StatementUnreadable when the text isn't an amount.
     */
    public static function kobo(mixed $amount): ?int
    {
        $text = self::text($amount);
        if ($text === null) {
            return null;
        }

        $text = str_replace([',', ' ', '₦', 'NGN'], '', strtoupper($text));
        $negative = false;

        if (preg_match('/^\((.*)\)$/', $text, $matches) === 1) {
            [$negative, $text] = [true, $matches[1]];
        }
        if (str_ends_with($text, 'DR')) {
            [$negative, $text] = [true, substr($text, 0, -2)];
        } elseif (str_ends_with($text, 'CR')) {
            $text = substr($text, 0, -2);
        }
        if (str_starts_with($text, '-')) {
            [$negative, $text] = [! $negative, substr($text, 1)];
        }

        if (preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $text, $matches) !== 1) {
            throw StatementUnreadable::unclear();
        }

        $kobo = (int) $matches[1] * 100 + (int) str_pad($matches[2] ?? '', 2, '0');

        return $negative ? -$kobo : $kobo;
    }

    /**
     * Build one statement row. Exactly one of money in or money out must be filled.
     *
     * @throws StatementUnreadable
     */
    private static function line(mixed $row): StatementLine
    {
        if (! is_array($row)) {
            throw StatementUnreadable::unclear();
        }

        $date = self::date($row['date'] ?? null);
        $narration = self::text($row['description'] ?? null);
        $moneyIn = self::kobo($row['money_in'] ?? null);
        $moneyOut = self::kobo($row['money_out'] ?? null);

        // A zero in the other column is the same as an empty one.
        $moneyIn = $moneyIn === 0 && $moneyOut !== null ? null : $moneyIn;
        $moneyOut = $moneyOut === 0 && $moneyIn !== null ? null : $moneyOut;

        if ($date === null || $narration === null || ($moneyIn === null) === ($moneyOut === null)) {
            throw StatementUnreadable::unclear();
        }

        $amount = $moneyIn ?? $moneyOut;
        if ($amount <= 0) {
            throw StatementUnreadable::unclear();
        }

        return new StatementLine(
            date: $date,
            valueDate: self::date($row['value_date'] ?? null),
            narration: mb_substr($narration, 0, 1000),
            reference: ($reference = self::text($row['reference'] ?? null)) === null ? null : mb_substr($reference, 0, 255),
            direction: $moneyIn !== null ? TransactionDirection::Credit : TransactionDirection::Debit,
            amountKobo: $amount,
            balanceAfterKobo: self::kobo($row['balance'] ?? null),
        );
    }

    /**
     * Read a YYYY-MM-DD date. Null when there is none.
     *
     * @throws StatementUnreadable when the text isn't a real date.
     */
    private static function date(mixed $value): ?CarbonImmutable
    {
        $text = self::text($value);
        if ($text === null) {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $text);
        } catch (Throwable) {
            $date = null;
        }

        if (! $date instanceof CarbonImmutable || $date->format('Y-m-d') !== $text || $date->year < 2000 || $date->isAfter(now()->addDay())) {
            throw StatementUnreadable::unclear();
        }

        return $date;
    }

    /**
     * Get trimmed text, or null when it's empty or not text at all.
     */
    private static function text(mixed $value): ?string
    {
        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

        return $value === '' ? null : $value;
    }
}
