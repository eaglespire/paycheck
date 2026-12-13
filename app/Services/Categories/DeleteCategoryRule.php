<?php

namespace App\Services\Categories;

use App\Enums\AuditEvent;
use App\Models\CategoryRule;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Support\Facades\DB;

/**
 * Forget a remembered rule. Rows it already filed keep their category;
 * it just won't file new ones.
 */
class DeleteCategoryRule
{
    public function __construct(private RecordActivity $recordActivity) {}

    public function handle(CategoryRule $rule, User $actor): void
    {
        DB::transaction(function () use ($rule, $actor): void {
            $this->recordActivity->handle(AuditEvent::CategoryRuleDeleted, $rule->business, null, [
                'phrase' => $rule->phrase,
                'category' => $rule->category->name,
            ], $actor);

            $rule->delete();
        });
    }
}
