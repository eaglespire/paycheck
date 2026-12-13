<?php

namespace App\Services\Statements;

use App\Exceptions\StatementUnreadable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Reads bank statements with OpenAI's Responses API.
 *
 * The PDF is sent as it is: the model sees each page's text and image, so it
 * reads typed and scanned statements alike. The reply is held to the shared
 * JSON schema, and OpenAI is told not to keep the request (store: false).
 * Rate limits and server errors are retried here, then by the job.
 */
class OpenAiStatementReader implements StatementReader
{
    private const string Endpoint = 'https://api.openai.com/v1/responses';

    /**
     * Read a statement.
     */
    public function read(string $pdf): StatementReading
    {
        $model = config()->string('statements.reader.openai.model');
        $reply = $this->ask($pdf, $model);

        if (data_get($reply, 'status') === 'incomplete') {
            throw data_get($reply, 'incomplete_details.reason') === 'content_filter'
                ? StatementUnreadable::declined()
                : StatementUnreadable::tooLong();
        }

        $text = '';
        foreach ($this->replyParts($reply) as $part) {
            if ($part['type'] === 'refusal') {
                throw StatementUnreadable::declined();
            }

            if ($part['type'] === 'output_text' && is_string($part['text'] ?? null)) {
                $text .= $part['text'];
            }
        }

        $data = json_decode($text, true);
        if (! is_array($data)) {
            throw StatementUnreadable::unclear();
        }

        $usedModel = data_get($reply, 'model');

        /** @var array<string, mixed> $data */
        return StatementReading::fromArray(
            $data,
            is_string($usedModel) ? $usedModel : $model,
            (int) data_get($reply, 'usage.input_tokens', 0),
            (int) data_get($reply, 'usage.output_tokens', 0),
        );
    }

    /**
     * Send the statement to OpenAI and wait for the whole reply.
     *
     * @return array<string, mixed>
     */
    private function ask(string $pdf, string $model): array
    {
        $apiKey = config('services.openai.api_key');
        if (! is_string($apiKey) || $apiKey === '') {
            throw new RuntimeException('OPENAI_API_KEY is not set, so statements can’t be read.');
        }

        $reply = Http::withToken($apiKey)
            ->acceptJson()
            ->connectTimeout(15)
            ->timeout(config()->integer('statements.reader.openai.timeout'))
            ->retry(3, 2_000, fn (Throwable $exception): bool => $exception instanceof RequestException
                && ($exception->response->status() === 429 || $exception->response->serverError()))
            ->post(self::Endpoint, [
                'model' => $model,
                'instructions' => ReadingInstructions::text(),
                'input' => [[
                    'role' => 'user',
                    'content' => [
                        ['type' => 'input_file', 'filename' => 'statement.pdf', 'file_data' => 'data:application/pdf;base64,'.base64_encode($pdf)],
                        ['type' => 'input_text', 'text' => 'Read this bank statement.'],
                    ],
                ]],
                'text' => ['format' => [
                    'type' => 'json_schema',
                    'name' => 'bank_statement',
                    'strict' => true,
                    'schema' => ReadingInstructions::schema(),
                ]],
                'reasoning' => ['effort' => config()->string('statements.reader.effort')],
                'max_output_tokens' => config()->integer('statements.reader.max_tokens'),
                'store' => false,
            ])
            ->json();

        if (! is_array($reply)) {
            throw new RuntimeException('The statement reader returned an unexpected reply.');
        }

        /** @var array<string, mixed> $reply */
        return $reply;
    }

    /**
     * The content parts of the reply's messages, skipping reasoning items.
     *
     * @param  array<string, mixed>  $reply
     * @return list<array{type: string, text?: mixed}>
     */
    private function replyParts(array $reply): array
    {
        $parts = [];

        foreach ((array) ($reply['output'] ?? []) as $item) {
            if (! is_array($item) || ($item['type'] ?? null) !== 'message') {
                continue;
            }

            foreach ((array) ($item['content'] ?? []) as $part) {
                if (is_array($part) && is_string($part['type'] ?? null)) {
                    $parts[] = $part;
                }
            }
        }

        return $parts;
    }
}
