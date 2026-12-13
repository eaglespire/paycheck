<?php

namespace App\Services\Categories;

use App\Enums\CategorySource;
use App\Enums\TransactionDirection;
use App\Models\Business;
use App\Models\Category;
use App\Models\Transaction;

/**
 * Categorise rows that have no category yet, using the business's own
 * rules first and then the built-in ones. Within each, the longest phrase
 * wins, so "SMS ALERT REVERSAL" beats "SMS ALERT". Rows that already have
 * a category, or are half of a transfer between own accounts, are left alone.
 */
class CategoriseByRules
{
    /**
     * Categorise the rows and return how many got a category.
     *
     * @param  iterable<Transaction>  $transactions
     */
    public function handle(Business $business, iterable $transactions): int
    {
        $rules = $this->rules($business);
        if ($rules === []) {
            return 0;
        }

        /** @var array<string, list<int>> $idsByTarget */
        $idsByTarget = [];

        foreach ($transactions as $transaction) {
            if ($transaction->category_id !== null || $transaction->matched_transaction_id !== null) {
                continue;
            }

            foreach ($rules as $rule) {
                if (($rule['direction'] === null || $rule['direction'] === $transaction->direction)
                    && DescriptionMatcher::matches($transaction->narration, $rule['phrase'])) {
                    $idsByTarget[$rule['category_id'].'|'.$rule['source']->value][] = $transaction->id;

                    break;
                }
            }
        }

        $categorised = 0;

        foreach ($idsByTarget as $target => $ids) {
            [$categoryId, $source] = explode('|', $target);

            $categorised += Transaction::query()
                ->whereIn('id', $ids)
                ->update(['category_id' => (int) $categoryId, 'category_source' => $source, 'suggested_category_id' => null]);
        }

        return $categorised;
    }

    /**
     * The rules to try, in order.
     *
     * @return list<array{phrase: string, direction: TransactionDirection|null, category_id: int, source: CategorySource}>
     */
    private function rules(Business $business): array
    {
        $categories = $business->categories()->active()->get()->keyBy('id');

        $own = $business->categoryRules()
            ->get()
            ->filter(fn ($rule): bool => $categories->has($rule->category_id))
            ->map(fn ($rule): array => [
                'phrase' => $rule->phrase,
                'direction' => $rule->direction,
                'category_id' => $rule->category_id,
                'source' => CategorySource::Rule,
            ])
            ->sortByDesc(fn (array $rule): int => mb_strlen($rule['phrase']))
            ->values()
            ->all();

        $byName = $categories->keyBy(fn (Category $category): string => mb_strtolower($category->name));
        $builtIn = [];

        foreach (BuiltInRules::Rules as $phrase => [$name, $direction]) {
            $category = $byName->get(mb_strtolower($name));

            if ($category === null || ($direction !== null && ! $category->fits($direction))) {
                continue;
            }

            $builtIn[] = ['phrase' => $phrase, 'direction' => $direction, 'category_id' => $category->id, 'source' => CategorySource::BuiltIn];
        }

        usort($builtIn, fn (array $a, array $b): int => mb_strlen($b['phrase']) <=> mb_strlen($a['phrase']));

        return [...$own, ...$builtIn];
    }
}
