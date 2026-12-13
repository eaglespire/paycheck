<?php

namespace App\Services\Categories;

use App\Enums\AuditEvent;
use App\Enums\CategorySource;
use App\Enums\TransactionDirection;
use App\Models\Business;
use App\Models\Category;
use App\Models\CategoryRule;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Activity\RecordActivity;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Remember that money moving one way whose description contains a phrase
 * goes into a category, and file the matching rows under it now.
 *
 * Rows a person categorised themselves are never changed. Rows a rule
 * categorised are, because the person is correcting what the rules did.
 */
class RememberCategoryRule
{
    public function __construct(private RecordActivity $recordActivity) {}

    /**
     * Save the rule and apply it. Returns the rule and how many rows it filed.
     *
     * @return array{0: CategoryRule, 1: int}
     */
    public function handle(Business $business, Category $category, TransactionDirection $direction, string $phrase, User $actor): array
    {
        $phrase = DescriptionMatcher::normalise($phrase);

        return DB::transaction(function () use ($business, $category, $direction, $phrase, $actor): array {
            $rule = $business->categoryRules()->updateOrCreate(
                ['direction' => $direction, 'phrase' => $phrase],
                ['category_id' => $category->id, 'created_by' => $actor->id],
            );

            $rows = self::matching($business, $direction, $phrase, $category);
            $applied = $rows->isEmpty() ? 0 : Transaction::query()->whereIn('id', $rows->modelKeys())->update([
                'category_id' => $category->id,
                'category_source' => CategorySource::Rule->value,
                'suggested_category_id' => null,
            ]);

            $this->recordActivity->handle(AuditEvent::CategoryRuleAdded, $business, $rule, [
                'phrase' => $phrase,
                'category' => $category->name,
                'rows' => $applied,
            ], $actor);

            return [$rule, $applied];
        });
    }

    /**
     * Find the rows a rule would file: the business's rows moving this way
     * whose description contains the phrase, that a person hasn't
     * categorised and that aren't in the category already.
     *
     * @return Collection<int, Transaction>
     */
    public static function matching(Business $business, TransactionDirection $direction, string $phrase, ?Category $category = null): Collection
    {
        $phrase = DescriptionMatcher::normalise($phrase);
        $words = explode(' ', $phrase);
        usort($words, fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

        return $business->transactions()
            ->where('direction', $direction)
            ->where(fn ($query) => $query->whereNull('category_source')->orWhere('category_source', '!=', CategorySource::Manual->value))
            ->when($category !== null, fn ($query) => $query->where(fn ($query) => $query->whereNull('category_id')->orWhere('category_id', '!=', $category?->id)))
            ->where('narration', 'like', '%'.addcslashes($words[0], '%_\\').'%')
            ->get(['id', 'narration'])
            ->filter(fn (Transaction $transaction): bool => DescriptionMatcher::matches($transaction->narration, $phrase))
            ->values();
    }
}
