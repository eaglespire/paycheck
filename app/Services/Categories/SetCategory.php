<?php

namespace App\Services\Categories;

use App\Enums\CategorySource;
use App\Models\Category;
use App\Models\Transaction;

/**
 * File rows under a category a person chose, or take them out of their
 * category. Any suggestion is dropped either way. The caller checks the
 * category fits each row's direction.
 */
class SetCategory
{
    /**
     * Set the category and return how many rows changed.
     *
     * @param  iterable<Transaction>  $transactions
     */
    public function handle(iterable $transactions, ?Category $category): int
    {
        $ids = [];
        foreach ($transactions as $transaction) {
            $ids[] = $transaction->id;
        }

        if ($ids === []) {
            return 0;
        }

        return Transaction::query()->whereIn('id', $ids)->update([
            'category_id' => $category?->id,
            'category_source' => $category === null ? null : CategorySource::Manual->value,
            'suggested_category_id' => null,
        ]);
    }
}
