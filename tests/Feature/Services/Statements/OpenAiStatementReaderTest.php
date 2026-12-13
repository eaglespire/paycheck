<?php

use App\Exceptions\StatementUnreadable;
use App\Services\Statements\AnthropicStatementReader;
use App\Services\Statements\OpenAiStatementReader;
use App\Services\Statements\ReadingInstructions;
use App\Services\Statements\StatementReader;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\Fakes\FakeStatementReader;

beforeEach(function () {
    config([
        'services.openai.api_key' => 'sk-openai-test-fake',
        'statements.reader.openai.model' => 'gpt-6-luna',
        'statements.reader.effort' => 'low',
    ]);

    $this->reply = fn (array $content, string $status = 'completed', ?string $reason = null): array => [
        'id' => 'resp_1',
        'object' => 'response',
        'model' => 'gpt-6-luna',
        'status' => $status,
        'incomplete_details' => $reason === null ? null : ['reason' => $reason],
        'output' => [
            ['type' => 'reasoning', 'id' => 'rs_1', 'summary' => []],
            ['type' => 'message', 'id' => 'msg_1', 'role' => 'assistant', 'content' => $content],
        ],
        'usage' => ['input_tokens' => 1500, 'output_tokens' => 420],
    ];

    $this->answer = ['type' => 'output_text', 'text' => json_encode(FakeStatementReader::statement(), JSON_THROW_ON_ERROR)];
});

it('sends the PDF with the JSON schema, privately, and reads the reply', function () {
    Http::fake(['api.openai.com/*' => Http::response(($this->reply)([$this->answer]))]);

    $reading = (new OpenAiStatementReader)->read('%PDF-1.4 statement');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.openai.com/v1/responses'
        && $request->hasHeader('Authorization', 'Bearer sk-openai-test-fake')
        && $request['model'] === 'gpt-6-luna'
        && $request['store'] === false
        && $request['reasoning'] === ['effort' => 'low']
        && $request['text']['format'] === ['type' => 'json_schema', 'name' => 'bank_statement', 'strict' => true, 'schema' => ReadingInstructions::schema()]
        && $request['input'][0]['content'][0] === ['type' => 'input_file', 'filename' => 'statement.pdf', 'file_data' => 'data:application/pdf;base64,'.base64_encode('%PDF-1.4 statement')]
        && str_contains($request['instructions'], 'Nigerian bank statements'));

    expect($reading->lines)->toHaveCount(2)
        ->and($reading->model)->toBe('gpt-6-luna')
        ->and($reading->inputTokens)->toBe(1500)
        ->and($reading->outputTokens)->toBe(420);
});

it('explains a reply it can’t use', function (array $content, string $status, ?string $reason, string $message) {
    Http::fake(['api.openai.com/*' => Http::response(($this->reply)($content, $status, $reason))]);

    expect(fn () => (new OpenAiStatementReader)->read('%PDF-1.4'))->toThrow(StatementUnreadable::class, $message);
})->with([
    'ran out of room' => [[], 'incomplete', 'max_output_tokens', 'too long to read in one go'],
    'filtered' => [[], 'incomplete', 'content_filter', 'Make sure it’s a bank statement'],
    'declined' => [[['type' => 'refusal', 'refusal' => 'I can’t help with that.']], 'completed', null, 'Make sure it’s a bank statement'],
    'not JSON' => [[['type' => 'output_text', 'text' => 'Here are the rows:']], 'completed', null, 'couldn’t read this statement clearly'],
]);

it('tries again when OpenAI is busy', function () {
    Sleep::fake();
    Http::fake(['api.openai.com/*' => Http::sequence()
        ->push(['error' => ['message' => 'Rate limit reached']], 429)
        ->push(($this->reply)([$this->answer]))]);

    expect((new OpenAiStatementReader)->read('%PDF-1.4')->lines)->toHaveCount(2);

    Http::assertSentCount(2);
});

it('doesn’t repeat a request OpenAI rejected', function () {
    Http::fake(['api.openai.com/*' => Http::response(['error' => ['message' => 'Invalid schema']], 400)]);

    expect(fn () => (new OpenAiStatementReader)->read('%PDF-1.4'))->toThrow(RequestException::class);

    Http::assertSentCount(1);
});

it('won’t ask OpenAI without an API key', function () {
    config(['services.openai.api_key' => null]);
    Http::fake();

    expect(fn () => (new OpenAiStatementReader)->read('%PDF-1.4'))->toThrow(RuntimeException::class, 'OPENAI_API_KEY is not set');

    Http::assertNothingSent();
});

it('uses the provider chosen in the settings', function (string $driver, string $reader) {
    config(['statements.reader.driver' => $driver]);
    app()->forgetInstance(StatementReader::class);

    expect(app(StatementReader::class))->toBeInstanceOf($reader);
})->with([
    'openai' => ['openai', OpenAiStatementReader::class],
    'anthropic' => ['anthropic', AnthropicStatementReader::class],
]);

it('refuses a provider it doesn’t know', function () {
    config(['statements.reader.driver' => 'gemini']);
    app()->forgetInstance(StatementReader::class);

    app(StatementReader::class);
})->throws(InvalidArgumentException::class, 'must be openai or anthropic');
