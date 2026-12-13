<?php

namespace App\Services\Categories;

use App\Enums\CategoryKind;
use App\Enums\TransactionDirection;

/**
 * Suggests a category for bank statement rows from their text alone.
 *
 * Suggestions are only shown until a person confirms one, so they never
 * count toward turnover on their own.
 */
interface CategorySuggester
{
    /**
     * Whether suggestions are switched on.
     */
    public function enabled(): bool;

    /**
     * Suggest a category for each row, by the category's name. Rows with no
     * good match are left out. Throws when the service can't be reached.
     *
     * @param  list<array{description: string, direction: TransactionDirection, amount_kobo: int}>  $rows
     * @param  list<array{name: string, kind: CategoryKind}>  $categories
     * @return array<int, string> The suggested category name, keyed by the row's index.
     */
    public function suggest(array $rows, array $categories): array;
}
