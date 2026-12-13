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
 * reads typed and scanned statements alike. The reply is held to the shared
 * JSON schema, and it is streamed so a long statement doesn't time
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
        $model = config()->string('statements.reader.anthropic.model');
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

        $timeout = config()->integer('statements.reader.anthropic.timeout');

        $client = new Client(apiKey: $apiKey, requestOptions: [
            'streamingTransporter' => $this->transporter ?? new GuzzleClient(['connect_timeout' => 15, 'read_timeout' => $timeout, 'stream' => true]),
            'maxRetries' => 2,
        ]);

        $stream = $client->messages->createStream(
            maxTokens: config()->integer('statements.reader.max_tokens'),
            model: $model,
            system: ReadingInstructions::text(),
            outputConfig: [
                'effort' => Effort::tryFrom(config()->string('statements.reader.effort')) ?? Effort::MEDIUM,
                'format' => ['type' => 'json_schema', 'schema' => ReadingInstructions::schema()],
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
}
