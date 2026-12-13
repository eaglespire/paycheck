<?php

namespace App\Services\Categories;

use App\Enums\AuditEvent;
use App\Models\Category;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;

/**
 * Rename a category, or archive it or bring it back. An archived category
 * keeps its rows but can't be chosen for new ones, and its rules stop
 * filing rows until it's back.
 */
class UpdateCategory
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(Category $category, ?string $name, ?bool $archived, User $actor): Category
    {
        return DB::transaction(function () use ($category, $name, $archived, $actor): Category {
            if ($name !== null && $name !== $category->name) {
                $from = $category->name;
                $category->update(['name' => $name]);

                $this->recordActivity->handle(AuditEvent::CategoryRenamed, $category->business, $category, [
                    'from' => $from,
                    'to' => $name,
                ], $actor);
            }

            if ($archived !== null && $archived !== $category->isArchived()) {
                $category->update(['archived_at' => $archived ? now() : null]);

                $this->recordActivity->handle(
                    $archived ? AuditEvent::CategoryArchived : AuditEvent::CategoryRestored,
                    $category->business,
                    $category,
                    ['name' => $category->name],
                    $actor,
                );
            }

            return $category;
        });
    }
}
