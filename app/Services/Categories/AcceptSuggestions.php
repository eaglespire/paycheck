<?php

namespace App\Services\Categories;

use App\Enums\CategorySource;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Upload;

/**
 * File every row on a statement under the category the AI suggested for it,
 * as if a person had chosen each one. Suggestions for a category that has
 * since been archived, or that no longer fits the row, are skipped.
 */
class AcceptSuggestions
{
    /**
     * Accept the suggestions and return how many rows were filed.
     */
    public function handle(Upload $upload): int
    {
        $rows = $upload->transactions()
            ->whereNull('category_id')
            ->whereNotNull('suggested_category_id')
            ->with('suggestedCategory')
            ->get();

        /** @var array<int, list<int>> $idsByCategory */
        $idsByCategory = [];

        foreach ($rows as $row) {
            $category = $row->suggestedCategory;

            if ($category instanceof Category && ! $category->isArchived() && $category->fits($row->direction)) {
                $idsByCategory[$category->id][] = $row->id;
            }
        }

        $accepted = 0;

        foreach ($idsByCategory as $categoryId => $ids) {
            $accepted += Transaction::query()->whereIn('id', $ids)->update([
                'category_id' => $categoryId,
                'category_source' => CategorySource::Manual->value,
                'suggested_category_id' => null,
            ]);
        }

        return $accepted;
    }
}
