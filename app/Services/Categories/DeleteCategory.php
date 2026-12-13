<?php

namespace App\Services\Categories;

use App\Enums\AuditEvent;
use App\Models\Category;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;

/**
 * Delete a category, with its rules. Only for a category no row uses: one
 * in use is archived instead (UpdateCategory), so no row loses its category.
 */
class DeleteCategory
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(Category $category, User $actor): void
    {
        DB::transaction(function () use ($category, $actor): void {
            $this->recordActivity->handle(AuditEvent::CategoryDeleted, $category->business, null, [
                'name' => $category->name,
            ], $actor);

            $category->delete();
        });
    }
}
