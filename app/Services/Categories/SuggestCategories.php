<?php

namespace App\Services\Categories;

use App\Models\Business;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;

/**
 * Ask the AI to suggest a category for rows that have none yet.
 *
 * Rows with the same description and direction are sent once. A suggestion
 * is kept only if it's one of the business's active categories and fits
 * the row's direction; rows the AI isn't sure about lose any old suggestion.
 * Each batch is saved as it comes back, so a failure part-way keeps the
 * suggestions already made. Throws when the AI can't be reached.
 */
class SuggestCategories
{
    public function __construct(private CategorySuggester $suggester) {}

    /**
     * Suggest categories and return how many rows got one.
     *
     * @param  iterable<Transaction>  $transactions
     */
    public function handle(Business $business, iterable $transactions): int
    {
        if (! $this->suggester->enabled()) {
            return 0;
        }

        $categories = $business->categories()->active()->orderBy('name')->get();
        if ($categories->isEmpty()) {
            return 0;
        }

        /** @var array<string, array{row: Transaction, ids: list<int>}> $groups */
        $groups = [];

        foreach ($transactions as $transaction) {
            if ($transaction->category_id !== null || $transaction->matched_transaction_id !== null) {
                continue;
            }

            $key = $transaction->direction->value.'|'.DescriptionMatcher::normalise($transaction->narration);
            $groups[$key] ??= ['row' => $transaction, 'ids' => []];
            $groups[$key]['ids'][] = $transaction->id;
        }

        $byName = $categories->keyBy('name');
        $list = array_values($categories->map(fn (Category $category): array => ['name' => $category->name, 'kind' => $category->kind])->all());
        $suggested = 0;

        foreach (array_chunk(array_values($groups), max(1, config()->integer('statements.suggestions.batch_size'))) as $batch) {
            $answers = $this->suggester->suggest(array_map(fn (array $group): array => [
                'description' => $group['row']->narration,
                'direction' => $group['row']->direction,
                'amount_kobo' => $group['row']->amount_kobo,
            ], $batch), $list);

            /** @var array<int, list<int>> $idsByCategory */
            $idsByCategory = [];
            $unsure = [];

            foreach ($batch as $index => $group) {
                $category = isset($answers[$index]) ? $byName->get($answers[$index]) : null;

                if ($category !== null && $category->fits($group['row']->direction)) {
                    $idsByCategory[$category->id] = [...$idsByCategory[$category->id] ?? [], ...$group['ids']];
                } else {
                    array_push($unsure, ...$group['ids']);
                }
            }

            foreach ($idsByCategory as $categoryId => $ids) {
                $suggested += $this->uncategorised($ids)->update(['suggested_category_id' => $categoryId]);
            }

            if ($unsure !== []) {
                $this->uncategorised($unsure)->update(['suggested_category_id' => null]);
            }
        }

        return $suggested;
    }

    /**
     * The rows, as long as nobody categorised them meanwhile.
     *
     * @param  list<int>  $ids
     * @return Builder<Transaction>
     */
    private function uncategorised(array $ids): Builder
    {
        return Transaction::query()->whereIn('id', $ids)->whereNull('category_id');
    }
}
