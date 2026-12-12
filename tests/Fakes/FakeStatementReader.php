<?php

namespace Tests\Fakes;

use App\Services\Statements\StatementReader;
use App\Services\Statements\StatementReading;
use Throwable;

/**
 * Stands in for the AI in tests, so no test ever calls a paid service.
 *
 * By default it reads a small statement whose figures add up. Tests change
 * the answer with answer() or make it fail with fail().
 */
class FakeStatementReader implements StatementReader
{
    /** @var array<string, mixed> */
    public array $answer;

    public ?Throwable $failure = null;

    /** @var list<string> The PDFs it was asked to read. */
    public array $reads = [];

    public function __construct()
    {
        $this->answer = self::statement();
    }

    /**
     * Read a statement.
     */
    public function read(string $pdf): StatementReading
    {
        $this->reads[] = $pdf;

        if ($this->failure !== null) {
            throw $this->failure;
        }

        return StatementReading::fromArray($this->answer, 'fake-model', 12_000, 3_000);
    }

    /**
     * Answer with this statement, in the reader's raw shape.
     *
     * @param  array<string, mixed>  $answer
     */
    public function answer(array $answer): self
    {
        $this->answer = $answer;

        return $this;
    }

    /**
     * Throw this when asked to read.
     */
    public function fail(Throwable $failure): self
    {
        $this->failure = $failure;

        return $this;
    }

    /**
     * A small statement whose figures add up: ₦100,000 opening, ₦50,000 in,
     * ₦20,000 out, ₦130,000 closing.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function statement(array $overrides = []): array
    {
        return [
            'is_bank_statement' => true,
            'bank_name' => 'Guaranty Trust Bank',
            'account_name' => 'BOLA BAKES LIMITED',
            'account_number' => '0123456789',
            'currency' => 'NGN',
            'period_start' => '2026-11-01',
            'period_end' => '2026-11-30',
            'opening_balance' => '100000.00',
            'closing_balance' => '130000.00',
            'transactions' => [
                ['date' => '2026-11-03', 'value_date' => '2026-11-03', 'description' => 'TRF FROM ADA OKAFOR', 'reference' => 'REF001', 'money_in' => '50000.00', 'money_out' => null, 'balance' => '150000.00'],
                ['date' => '2026-11-10', 'value_date' => null, 'description' => 'POS PURCHASE SHOPRITE', 'reference' => null, 'money_in' => null, 'money_out' => '20000.00', 'balance' => '130000.00'],
            ],
            ...$overrides,
        ];
    }
}
