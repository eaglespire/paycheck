<?php

namespace App\Services\Categories;

use App\Enums\CategoryKind;
use App\Enums\TransactionDirection;
use App\Integrations\OpenAi\OpenAiClient;
use App\Models\Transaction;
use RuntimeException;

/**
 * Suggests categories with OpenAI's Responses API.
 *
 * Only each row's description, direction and amount are sent, with the
 * business's category names. The answer is held to a schema whose only
 * allowed values are those names or null, so the model can't invent one.
 */
class OpenAiCategorySuggester implements CategorySuggester
{
    public function __construct(private OpenAiClient $client = new OpenAiClient) {}

    /**
     * Whether suggestions are switched on.
     */
    public function enabled(): bool
    {
        return config()->boolean('statements.suggestions.enabled') && OpenAiClient::hasKey();
    }

    /**
     * Suggest a category for each row.
     *
     * @param  list<array{description: string, direction: TransactionDirection, amount_kobo: int}>  $rows
     * @param  list<array{name: string, kind: CategoryKind}>  $categories
     * @return array<int, string>
     */
    public function suggest(array $rows, array $categories): array
    {
        if ($rows === [] || $categories === []) {
            return [];
        }

        $names = array_column($categories, 'name');

        $reply = $this->client->respond([
            'model' => config()->string('statements.suggestions.model'),
            'instructions' => $this->instructions(),
            'input' => [[
                'role' => 'user',
                'content' => [['type' => 'input_text', 'text' => json_encode([
                    'categories' => array_map(fn (array $category): array => [
                        'name' => $category['name'],
                        'kind' => $category['kind']->value,
                    ], $categories),
                    'rows' => array_map(fn (array $row, int $index): array => [
                        'row' => $index,
                        'description' => $row['description'],
                        'money' => $row['direction'] === TransactionDirection::Credit ? 'in' : 'out',
                        'amount' => Transaction::formatNaira($row['amount_kobo']),
                    ], $rows, array_keys($rows)),
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]],
            ]],
            'text' => ['format' => [
                'type' => 'json_schema',
                'name' => 'category_suggestions',
                'strict' => true,
                'schema' => $this->schema($names),
            ]],
            'reasoning' => ['effort' => config()->string('statements.suggestions.effort')],
            'max_output_tokens' => config()->integer('statements.suggestions.max_tokens'),
        ], config()->integer('statements.suggestions.timeout'), 'categories can’t be suggested');

        if (data_get($reply, 'status') === 'incomplete') {
            throw new RuntimeException('The category suggestions were cut short ('.data_get($reply, 'incomplete_details.reason', 'unknown').').');
        }

        $output = OpenAiClient::output($reply);
        if ($output['refused']) {
            return [];
        }

        $answer = json_decode($output['text'], true);
        if (! is_array($answer) || ! is_array($answer['suggestions'] ?? null)) {
            throw new RuntimeException('The category suggestions came back in an unexpected shape.');
        }

        $suggestions = [];

        foreach ($answer['suggestions'] as $suggestion) {
            $row = $suggestion['row'] ?? null;
            $name = $suggestion['category'] ?? null;

            if (is_int($row) && isset($rows[$row]) && is_string($name) && in_array($name, $names, true)) {
                $suggestions[$row] = $name;
            }
        }

        return $suggestions;
    }

    /**
     * What the model is told.
     */
    private function instructions(): string
    {
        return <<<'TEXT'
            You suggest bookkeeping categories for rows from a Nigerian business's bank statement.

            For each row, choose the category from the list that best fits, using the description, whether money came in or went out, and the amount. Rules:
            - "income" categories are only for money in; "expense" categories are only for money out. "transfer" and "financing" categories can be either.
            - Money moving between the business's own accounts is a transfer, not income or an expense. Reversals and refunds of earlier payments are not income.
            - Nigerian bank terms: NIP, TRF and FT are transfers; POS and WEB are card payments; USSD is a phone transfer; EMTL is the electronic money transfer levy; COT is a bank charge.
            - A transfer in from a person or company is usually a customer paying (a sales or income category), unless the description says it's a loan, a refund or the owner's own money.
            - Use null when you aren't reasonably sure. A wrong suggestion is worse than none.

            Answer with one entry per row, using the row numbers you were given.
            TEXT;
    }

    /**
     * The answer's shape.
     *
     * @param  list<string>  $names
     * @return array<string, mixed>
     */
    private function schema(array $names): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'suggestions' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'row' => ['type' => 'integer'],
                            'category' => ['type' => ['string', 'null'], 'enum' => [...$names, null]],
                        ],
                        'required' => ['row', 'category'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['suggestions'],
            'additionalProperties' => false,
        ];
    }
}
