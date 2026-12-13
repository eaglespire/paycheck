<?php

namespace App\Services\Statements;

use App\Exceptions\StatementUnreadable;
use App\Integrations\OpenAi\OpenAiClient;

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
    public function __construct(private OpenAiClient $client = new OpenAiClient) {}

    /**
     * Read a statement.
     */
    public function read(string $pdf): StatementReading
    {
        $model = config()->string('statements.reader.openai.model');

        $reply = $this->client->respond([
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
        ], config()->integer('statements.reader.openai.timeout'), 'statements can’t be read');

        if (data_get($reply, 'status') === 'incomplete') {
            throw data_get($reply, 'incomplete_details.reason') === 'content_filter'
                ? StatementUnreadable::declined()
                : StatementUnreadable::tooLong();
        }

        $output = OpenAiClient::output($reply);
        if ($output['refused']) {
            throw StatementUnreadable::declined();
        }

        $data = json_decode($output['text'], true);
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
}
