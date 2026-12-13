<?php

namespace App\Services\Categories;

use App\Enums\CategoryKind;
use App\Enums\TransactionDirection;

/**
 * Used when suggestions are switched off: never suggests anything.
 */
class NoCategorySuggester implements CategorySuggester
{
    /**
     * Whether suggestions are switched on.
     */
    public function enabled(): bool
    {
        return false;
    }

    /**
     * Suggest nothing.
     *
     * @param  list<array{description: string, direction: TransactionDirection, amount_kobo: int}>  $rows
     * @param  list<array{name: string, kind: CategoryKind}>  $categories
     * @return array<int, string>
     */
    public function suggest(array $rows, array $categories): array
    {
        return [];
    }
}
