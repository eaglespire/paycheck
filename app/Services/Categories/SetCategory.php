<?php

namespace App\Services\Categories;

use App\Enums\CategorySource;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\Transfers\UnpairTransfers;

/**
 * File rows under a category a person chose, or take them out of their
 * category. Any suggestion is dropped either way, and a row that was half of
 * a transfer between own accounts is unpaired, along with its other half.
 * The caller checks the category fits each row's direction.
 */
class SetCategory
{
    public function __construct(private UnpairTransfers $unpairTransfers) {}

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

        $this->unpairTransfers->handle(Transaction::query()->whereIn('id', $ids)->whereNotNull('matched_transaction_id')->get());

        return Transaction::query()->whereIn('id', $ids)->update([
            'category_id' => $category?->id,
            'category_source' => $category === null ? null : CategorySource::Manual->value,
            'suggested_category_id' => null,
        ]);
    }
}
