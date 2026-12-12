<?php

namespace App\Services\Statements;

use App\Enums\TransactionDirection;
use Carbon\CarbonImmutable;

/**
 * One row read from a bank statement: money in or out on a day.
 */
readonly class StatementLine
{
    public function __construct(
        public CarbonImmutable $date,
        public ?CarbonImmutable $valueDate,
        public string $narration,
        public ?string $reference,
        public TransactionDirection $direction,
        public int $amountKobo,
        public ?int $balanceAfterKobo,
    ) {}

    /**
     * Get the amount with its sign: positive for money in, negative for money out.
     */
    public function signedAmountKobo(): int
    {
        return $this->direction === TransactionDirection::Credit ? $this->amountKobo : -$this->amountKobo;
    }
}
