<?php

namespace App\Services\Categories;

use App\Enums\AuditEvent;
use App\Enums\CategoryKind;
use App\Models\Business;
use App\Models\Category;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;

/**
 * Add a category of the business's own.
 */
class AddCategory
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(Business $business, string $name, CategoryKind $kind, User $actor): Category
    {
        return DB::transaction(function () use ($business, $name, $kind, $actor): Category {
            $category = $business->categories()->create(['name' => $name, 'kind' => $kind]);

            $this->recordActivity->handle(AuditEvent::CategoryAdded, $business, $category, [
                'name' => $name,
                'kind' => $kind->value,
            ], $actor);

            return $category;
        });
    }
}
