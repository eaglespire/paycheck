<?php

use App\Enums\CategoryKind;
use App\Enums\TransactionDirection;
use App\Services\Categories\CategorySuggester;
use App\Services\Categories\NoCategorySuggester;
use App\Services\Categories\OpenAiCategorySuggester;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.openai.api_key' => 'sk-openai-test-fake',
        'statements.suggestions.enabled' => true,
        'statements.suggestions.model' => 'gpt-6-luna',
    ]);

    $this->rows = [
        ['description' => 'NIP TRF FROM ADA OKAFOR', 'direction' => TransactionDirection::Credit, 'amount_kobo' => 2_500_000],
        ['description' => 'TOTAL FILLING STATION', 'direction' => TransactionDirection::Debit, 'amount_kobo' => 1_200_000],
        ['description' => 'MISC 0042', 'direction' => TransactionDirection::Debit, 'amount_kobo' => 5_000],
    ];
    $this->categories = [
        ['name' => 'Sales', 'kind' => CategoryKind::Income],
        ['name' => 'Diesel & power', 'kind' => CategoryKind::Expense],
    ];

    $this->reply = fn (array $content, string $status = 'completed'): array => [
        'id' => 'resp_1',
        'model' => 'gpt-6-luna',
        'status' => $status,
        'incomplete_details' => $status === 'completed' ? null : ['reason' => 'max_output_tokens'],
        'output' => [
            ['type' => 'reasoning', 'id' => 'rs_1', 'summary' => []],
            ['type' => 'message', 'id' => 'msg_1', 'role' => 'assistant', 'content' => $content],
        ],
        'usage' => ['input_tokens' => 400, 'output_tokens' => 60],
    ];
    $this->answer = fn (array $suggestions): array => ['type' => 'output_text', 'text' => json_encode(['suggestions' => $suggestions], JSON_THROW_ON_ERROR)];
});

it('sends only the descriptions, directions and amounts, and holds the answer to the category names', function () {
    Http::fake(['api.openai.com/*' => Http::response(($this->reply)([($this->answer)([
        ['row' => 0, 'category' => 'Sales'],
        ['row' => 1, 'category' => 'Diesel & power'],
        ['row' => 2, 'category' => null],
    ])]))]);

    expect((new OpenAiCategorySuggester)->suggest($this->rows, $this->categories))->toBe([0 => 'Sales', 1 => 'Diesel & power']);

    Http::assertSent(function (Request $request): bool {
        $input = json_decode($request['input'][0]['content'][0]['text'], true);

        return $request['model'] === 'gpt-6-luna'
            && $request['store'] === false
            && $request['text']['format']['strict'] === true
            && $request['text']['format']['schema']['properties']['suggestions']['items']['properties']['category']['enum'] === ['Sales', 'Diesel & power', null]
            && $input['rows'][0] === ['row' => 0, 'description' => 'NIP TRF FROM ADA OKAFOR', 'money' => 'in', 'amount' => '₦25,000.00']
            && $input['categories'][1] === ['name' => 'Diesel & power', 'kind' => 'expense'];
    });
});

it('ignores rows and names it wasn’t given', function () {
    Http::fake(['api.openai.com/*' => Http::response(($this->reply)([($this->answer)([
        ['row' => 7, 'category' => 'Sales'],
        ['row' => 1, 'category' => 'Fuel'],
    ])]))]);

    expect((new OpenAiCategorySuggester)->suggest($this->rows, $this->categories))->toBe([]);
});

it('suggests nothing when the model refuses', function () {
    Http::fake(['api.openai.com/*' => Http::response(($this->reply)([['type' => 'refusal', 'refusal' => 'I can’t help with that.']]))]);

    expect((new OpenAiCategorySuggester)->suggest($this->rows, $this->categories))->toBe([]);
});

it('fails when the answer is cut short', function () {
    Http::fake(['api.openai.com/*' => Http::response(($this->reply)([], 'incomplete'))]);

    expect(fn () => (new OpenAiCategorySuggester)->suggest($this->rows, $this->categories))
        ->toThrow(RuntimeException::class, 'cut short (max_output_tokens)');
});

it('is on only with the setting and an OpenAI key', function (bool $setting, string $key, bool $enabled) {
    config(['statements.suggestions.enabled' => $setting, 'services.openai.api_key' => $key]);

    expect((new OpenAiCategorySuggester)->enabled())->toBe($enabled);
})->with([
    'on with a key' => [true, 'sk-openai-test-fake', true],
    'switched off' => [false, 'sk-openai-test-fake', false],
    'no key' => [true, '', false],
]);

it('is OpenAI’s, or off when statements are read by Anthropic', function (string $driver, string $suggester) {
    config(['statements.reader.driver' => $driver]);
    app()->forgetInstance(CategorySuggester::class);

    expect(app(CategorySuggester::class))->toBeInstanceOf($suggester);
})->with([
    'openai' => ['openai', OpenAiCategorySuggester::class],
    'anthropic' => ['anthropic', NoCategorySuggester::class],
]);
