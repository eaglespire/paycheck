<?php

use App\Enums\TransactionDirection;
use App\Exceptions\StatementUnreadable;
use App\Services\Statements\AnthropicStatementReader;
use App\Services\Statements\BalanceCheck;
use App\Services\Statements\ReadingInstructions;
use App\Services\Statements\StatementReading;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Tests\Fakes\FakeStatementReader;

describe('amounts', function () {
    it('turns amounts as printed into kobo', function (mixed $printed, ?int $kobo) {
        expect(StatementReading::kobo($printed))->toBe($kobo);
    })->with([
        'plain' => ['12500.00', 1_250_000],
        'commas' => ['1,234,567.89', 123_456_789],
        'one decimal' => ['10.5', 1_050],
        'no decimals' => ['7500', 750_000],
        'naira sign' => ['₦3,000.50', 300_050],
        'minus' => ['-3000.50', -300_050],
        'brackets' => ['(3,000.50)', -300_050],
        'DR suffix' => ['3,000.50 DR', -300_050],
        'CR suffix' => ['3,000.50CR', 300_050],
        'zero' => ['0.00', 0],
        'empty' => ['', null],
        'null' => [null, null],
    ]);

    it('rejects text that isn’t an amount', function (string $printed) {
        StatementReading::kobo($printed);
    })->with(['abc', '12.345', '1.2.3', '--5'])->throws(StatementUnreadable::class);
});

describe('reading a statement', function () {
    it('builds rows with directions, kobo and dates', function () {
        $reading = StatementReading::fromArray(FakeStatementReader::statement(), 'claude-haiku-5-5', 100, 50);

        expect($reading->openingBalanceKobo)->toBe(10_000_000)
            ->and($reading->closingBalanceKobo)->toBe(13_000_000)
            ->and($reading->periodStart->toDateString())->toBe('2026-11-01')
            ->and($reading->model)->toBe('claude-haiku-5-5')
            ->and($reading->lines)->toHaveCount(2)
            ->and($reading->lines[0]->direction)->toBe(TransactionDirection::Credit)
            ->and($reading->lines[0]->amountKobo)->toBe(5_000_000)
            ->and($reading->lines[0]->reference)->toBe('REF001')
            ->and($reading->lines[1]->direction)->toBe(TransactionDirection::Debit)
            ->and($reading->lines[1]->balanceAfterKobo)->toBe(13_000_000);
    });

    it('puts a newest-first statement in date order', function () {
        $statement = FakeStatementReader::statement();
        $statement['transactions'] = array_reverse($statement['transactions']);

        $reading = StatementReading::fromArray($statement, 'model');

        expect($reading->lines[0]->date->toDateString())->toBe('2026-11-03');
    });

    it('treats a zero in the other column as empty', function () {
        $statement = FakeStatementReader::statement();
        $statement['transactions'][0]['money_out'] = '0.00';

        expect(StatementReading::fromArray($statement, 'model')->lines[0]->direction)->toBe(TransactionDirection::Credit);
    });

    it('accepts a statement with no transactions', function () {
        $reading = StatementReading::fromArray(FakeStatementReader::statement(['transactions' => [], 'closing_balance' => '100000.00']), 'model');

        expect($reading->lines)->toBe([])
            ->and(BalanceCheck::of($reading)->passed())->toBeTrue();
    });

    it('refuses what it can’t trust', function (array $overrides, string $message) {
        expect(fn () => StatementReading::fromArray(FakeStatementReader::statement($overrides), 'model'))
            ->toThrow(StatementUnreadable::class, $message);
    })->with([
        'not a statement' => [['is_bank_statement' => false], 'doesn’t look like a bank statement'],
        'dollars' => [['currency' => 'USD'], 'This statement is in USD'],
        'no rows list' => [['transactions' => null], 'couldn’t read this statement clearly'],
        'both columns' => [['transactions' => [['date' => '2026-11-03', 'value_date' => null, 'description' => 'X', 'reference' => null, 'money_in' => '5.00', 'money_out' => '5.00', 'balance' => null]]], 'couldn’t read this statement clearly'],
        'neither column' => [['transactions' => [['date' => '2026-11-03', 'value_date' => null, 'description' => 'X', 'reference' => null, 'money_in' => null, 'money_out' => null, 'balance' => null]]], 'couldn’t read this statement clearly'],
        'day-first date' => [['transactions' => [['date' => '03/11/2026', 'value_date' => null, 'description' => 'X', 'reference' => null, 'money_in' => '5.00', 'money_out' => null, 'balance' => null]]], 'couldn’t read this statement clearly'],
        'impossible date' => [['transactions' => [['date' => '2026-02-30', 'value_date' => null, 'description' => 'X', 'reference' => null, 'money_in' => '5.00', 'money_out' => null, 'balance' => null]]], 'couldn’t read this statement clearly'],
        'future date' => [['transactions' => [['date' => '2099-01-01', 'value_date' => null, 'description' => 'X', 'reference' => null, 'money_in' => '5.00', 'money_out' => null, 'balance' => null]]], 'couldn’t read this statement clearly'],
        'no description' => [['transactions' => [['date' => '2026-11-03', 'value_date' => null, 'description' => '  ', 'reference' => null, 'money_in' => '5.00', 'money_out' => null, 'balance' => null]]], 'couldn’t read this statement clearly'],
    ]);
});

describe('the balance check', function () {
    it('passes when every figure adds up', function () {
        $check = BalanceCheck::of(StatementReading::fromArray(FakeStatementReader::statement(), 'model'));

        expect($check->result)->toBe(BalanceCheck::Passed)
            ->and($check->creditsKobo)->toBe(5_000_000)
            ->and($check->debitsKobo)->toBe(2_000_000)
            ->and($check->totalsAddUp)->toBeTrue()
            ->and($check->mismatches)->toBe([]);
    });

    it('flags a row whose balance doesn’t follow, once, and carries on from it', function () {
        $statement = FakeStatementReader::statement([
            'closing_balance' => '131000.00',
            'transactions' => [
                ['date' => '2026-11-03', 'value_date' => null, 'description' => 'TRF FROM ADA', 'reference' => null, 'money_in' => '50000.00', 'money_out' => null, 'balance' => '151000.00'],
                ['date' => '2026-11-10', 'value_date' => null, 'description' => 'POS', 'reference' => null, 'money_in' => null, 'money_out' => '20000.00', 'balance' => '131000.00'],
            ],
        ]);

        $check = BalanceCheck::of(StatementReading::fromArray($statement, 'model'));

        expect($check->result)->toBe(BalanceCheck::Failed)
            ->and($check->mismatchCount)->toBe(1)
            ->and($check->mismatches[0])->toMatchArray(['line' => 1, 'date' => '2026-11-03', 'expected_kobo' => 15_000_000, 'shown_kobo' => 15_100_000])
            ->and($check->totalsAddUp)->toBeFalse()
            ->and($check->expectedClosingKobo)->toBe(13_000_000);
    });

    it('fails when the totals don’t reach the closing balance', function () {
        $check = BalanceCheck::of(StatementReading::fromArray(FakeStatementReader::statement(['closing_balance' => '140000.00']), 'model'));

        expect($check->result)->toBe(BalanceCheck::Failed)
            ->and($check->mismatches)->toBe([])
            ->and($check->totalsAddUp)->toBeFalse();
    });

    it('can’t check a statement that shows no balances', function () {
        $statement = FakeStatementReader::statement(['opening_balance' => null, 'closing_balance' => null]);
        $statement['transactions'] = array_map(fn (array $row) => [...$row, 'balance' => null], $statement['transactions']);

        expect(BalanceCheck::of(StatementReading::fromArray($statement, 'model'))->result)->toBe(BalanceCheck::Unchecked);
    });

    it('checks running balances even without an opening balance', function () {
        $statement = FakeStatementReader::statement(['opening_balance' => null, 'closing_balance' => null]);
        $statement['transactions'][1]['balance'] = '125000.00';

        $check = BalanceCheck::of(StatementReading::fromArray($statement, 'model'));

        expect($check->result)->toBe(BalanceCheck::Failed)
            ->and($check->mismatches[0]['line'])->toBe(2);
    });
});

describe('the AI reader', function () {
    it('asks for a strict shape: every field required, nothing extra', function () {
        $schema = ReadingInstructions::schema();

        expect($schema['additionalProperties'])->toBeFalse()
            ->and($schema['required'])->toEqualCanonicalizing(array_keys($schema['properties']))
            ->and($schema['properties']['transactions']['items']['additionalProperties'])->toBeFalse()
            ->and($schema['properties']['transactions']['items']['required'])->toEqualCanonicalizing(array_keys($schema['properties']['transactions']['items']['properties']));
    });

    it('sends the PDF to Claude with the JSON schema, and reads the streamed reply', function (string $stopReason, ?string $error) {
        config(['services.anthropic.api_key' => 'sk-ant-test-fake', 'statements.reader.anthropic.model' => 'claude-haiku-5-5', 'statements.reader.effort' => 'low']);

        $answer = json_encode(FakeStatementReader::statement(), JSON_THROW_ON_ERROR);
        $event = fn (string $type, array $data): string => "event: {$type}\ndata: ".json_encode(['type' => $type, ...$data], JSON_THROW_ON_ERROR)."\n\n";
        $stream = $event('message_start', ['message' => ['id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-haiku-5-5', 'content' => [], 'stop_reason' => null, 'stop_sequence' => null, 'usage' => ['input_tokens' => 1500, 'output_tokens' => 1]]])
            .$event('content_block_start', ['index' => 0, 'content_block' => ['type' => 'text', 'text' => '']])
            .$event('content_block_delta', ['index' => 0, 'delta' => ['type' => 'text_delta', 'text' => substr($answer, 0, 100)]])
            .$event('content_block_delta', ['index' => 0, 'delta' => ['type' => 'text_delta', 'text' => substr($answer, 100)]])
            .$event('content_block_stop', ['index' => 0])
            .$event('message_delta', ['delta' => ['stop_reason' => $stopReason, 'stop_sequence' => null], 'usage' => ['output_tokens' => 420]])
            .$event('message_stop', []);

        $sent = [];
        $handler = HandlerStack::create(new MockHandler([
            new Response(200, ['Content-Type' => 'text/event-stream'], $stream),
        ]));
        $handler->push(Middleware::history($sent));

        $read = fn () => (new AnthropicStatementReader(new Client(['handler' => $handler])))->read('%PDF-1.4 statement');

        if ($error !== null) {
            expect($read)->toThrow(StatementUnreadable::class, $error);

            return;
        }

        $reading = $read();
        $body = json_decode((string) $sent[0]['request']->getBody(), true);

        expect((string) $sent[0]['request']->getUri())->toEndWith('/v1/messages')
            ->and($sent[0]['request']->getHeaderLine('Authorization'))->toBe('Bearer sk-ant-test-fake')
            ->and($body['model'])->toBe('claude-haiku-5-5')
            ->and($body['stream'])->toBeTrue()
            ->and($body['output_config']['effort'])->toBe('low')
            ->and($body['output_config']['format'])->toBe(['type' => 'json_schema', 'schema' => ReadingInstructions::schema()])
            ->and($body['messages'][0]['content'][0])->toBe(['type' => 'document', 'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => base64_encode('%PDF-1.4 statement')]])
            ->and($body['system'])->toContain('Nigerian bank statements');

        expect($reading->lines)->toHaveCount(2)
            ->and($reading->model)->toBe('claude-haiku-5-5')
            ->and($reading->inputTokens)->toBe(1500)
            ->and($reading->outputTokens)->toBe(420);
    })->with([
        'finished' => ['end_turn', null],
        'ran out of room' => ['max_tokens', 'too long to read in one go'],
        'declined' => ['refusal', 'Make sure it’s a bank statement'],
    ]);

    it('won’t ask Claude without an API key', function () {
        config(['services.anthropic.api_key' => null]);

        (new AnthropicStatementReader)->read('%PDF-1.4');
    })->throws(RuntimeException::class, 'ANTHROPIC_API_KEY is not set');
});
