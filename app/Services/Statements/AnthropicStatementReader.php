<?php

namespace App\Services\Statements;

use Anthropic\Client;
use Anthropic\Lib\Streaming\MessageAccumulator;
use Anthropic\Messages\Message;
use Anthropic\Messages\OutputConfig\Effort;
use Anthropic\Messages\StopReason;
use Anthropic\Messages\TextBlock;
use App\Exceptions\StatementUnreadable;
use GuzzleHttp\Client as GuzzleClient;
use Psr\Http\Client\ClientInterface;
use RuntimeException;

/**
 * Reads bank statements with Claude.
 *
 * The PDF is sent as it is: Claude sees each page's text and image, so it
 * reads typed and scanned statements alike. The reply is constrained to a
 * JSON schema, and the reply is streamed so a long statement doesn't time
 * out. Network errors and overloads are retried by the SDK, then by the job.
 */
class AnthropicStatementReader implements StatementReader
{
    /**
     * @param  ClientInterface|null  $transporter  The HTTP client for the streamed reply. Tests pass one that never reaches the network.
     */
    public function __construct(private ?ClientInterface $transporter = null) {}

    /**
     * Read a statement.
     */
    public function read(string $pdf): StatementReading
    {
        $model = config()->string('statements.reader.model');
        $message = $this->ask($pdf, $model);

        if ($message->stopReason === StopReason::REFUSAL->value) {
            throw StatementUnreadable::declined();
        }

        if ($message->stopReason === StopReason::MAX_TOKENS->value) {
            throw StatementUnreadable::tooLong();
        }

        $text = '';
        foreach ($message->content as $block) {
            if ($block instanceof TextBlock) {
                $text .= $block->text;
            }
        }

        $data = json_decode($text, true);
        if (! is_array($data)) {
            throw StatementUnreadable::unclear();
        }

        /** @var array<string, mixed> $data */
        return StatementReading::fromArray($data, $message->model, $message->usage->inputTokens, $message->usage->outputTokens);
    }

    /**
     * Send the statement to Claude and wait for the whole reply.
     */
    private function ask(string $pdf, string $model): Message
    {
        $apiKey = config('services.anthropic.api_key');
        if (! is_string($apiKey) || $apiKey === '') {
            throw new RuntimeException('ANTHROPIC_API_KEY is not set, so statements can’t be read.');
        }

        $timeout = config()->integer('statements.reader.timeout');

        $client = new Client(apiKey: $apiKey, requestOptions: [
            'streamingTransporter' => $this->transporter ?? new GuzzleClient(['connect_timeout' => 15, 'read_timeout' => $timeout, 'stream' => true]),
            'maxRetries' => 2,
        ]);

        $stream = $client->messages->createStream(
            maxTokens: config()->integer('statements.reader.max_tokens'),
            model: $model,
            system: $this->instructions(),
            outputConfig: [
                'effort' => Effort::tryFrom(config()->string('statements.reader.effort')) ?? Effort::MEDIUM,
                'format' => ['type' => 'json_schema', 'schema' => self::schema()],
            ],
            messages: [[
                'role' => 'user',
                'content' => [
                    ['type' => 'document', 'source' => ['type' => 'base64', 'mediaType' => 'application/pdf', 'data' => base64_encode($pdf)]],
                    ['type' => 'text', 'text' => 'Read this bank statement.'],
                ],
            ]],
        );

        $accumulator = MessageAccumulator::forMessages();
        foreach ($stream as $event) {
            $accumulator->accumulate($event);
        }

        $message = $accumulator->message();
        if (! $message instanceof Message) {
            throw new RuntimeException('The statement reader returned an unexpected reply.');
        }

        return $message;
    }

    /**
     * Tell Claude how to read a Nigerian bank statement.
     */
    private function instructions(): string
    {
        return <<<'TEXT'
            You read Nigerian bank statements for a bookkeeping app. The rows you return are saved as the business's financial records, and the app checks them against the statement's running balance, so copy every figure exactly as printed. Never estimate, round or invent a value.

            If the document is not a bank account statement (for example an invoice, a receipt, a transfer screenshot or a blank page), set is_bank_statement to false and leave everything else empty.

            Otherwise:
            - Return every transaction row on every page, oldest first. Skip lines that aren't transactions: "balance brought forward", opening and closing balance lines, page totals, summaries and headers repeated on each page.
            - Write dates as YYYY-MM-DD. Nigerian statements write dates day first (05/03/2026 is 5 March 2026).
            - Write amounts as plain numbers with a dot for kobo and no commas, currency signs or letters, e.g. 12500.00. A balance that is overdrawn (shown as DR, in brackets or with a minus) is negative, e.g. -3000.50.
            - Each row has money_in (credit) or money_out (debit), never both; leave the other empty. balance is the running balance printed on that row, if there is one.
            - description is the full narration on one line, including text that wraps onto the next line. reference is the transaction reference or cheque number, if it has its own column.
            - currency is the account's currency code, e.g. NGN or USD.
            TEXT;
    }

    /**
     * The shape of the reply, enforced by structured outputs.
     *
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        $optionalText = ['anyOf' => [['type' => 'string'], ['type' => 'null']]];

        return [
            'type' => 'object',
            'properties' => [
                'is_bank_statement' => ['type' => 'boolean'],
                'bank_name' => $optionalText,
                'account_name' => $optionalText,
                'account_number' => $optionalText,
                'currency' => $optionalText,
                'period_start' => $optionalText,
                'period_end' => $optionalText,
                'opening_balance' => $optionalText,
                'closing_balance' => $optionalText,
                'transactions' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'date' => ['type' => 'string'],
                            'value_date' => $optionalText,
                            'description' => ['type' => 'string'],
                            'reference' => $optionalText,
                            'money_in' => $optionalText,
                            'money_out' => $optionalText,
                            'balance' => $optionalText,
                        ],
                        'required' => ['date', 'value_date', 'description', 'reference', 'money_in', 'money_out', 'balance'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => [
                'is_bank_statement', 'bank_name', 'account_name', 'account_number', 'currency',
                'period_start', 'period_end', 'opening_balance', 'closing_balance', 'transactions',
            ],
            'additionalProperties' => false,
        ];
    }
}
