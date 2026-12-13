<?php

namespace App\Models;

use App\Enums\TransactionDirection;
use Database\Factories\CategoryRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A remembered rule: money in or out whose description contains the phrase
 * goes into the category. Phrases are stored as DescriptionMatcher
 * normalises them: capitals, single spaces, no punctuation.
 *
 * @property int $id
 * @property string $ulid
 * @property int $business_id
 * @property int $category_id
 * @property TransactionDirection $direction
 * @property string $phrase
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Business $business
 * @property-read Category $category
 * @property-read User|null $creator
 */
#[Fillable(['category_id', 'direction', 'phrase', 'created_by'])]
class CategoryRule extends Model
{
    /** @use HasFactory<CategoryRuleFactory> */
    use HasFactory, HasUlids;

    /**
     * Get the columns that should receive a unique identifier.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => TransactionDirection::class,
        ];
    }

    /**
     * Get the business the rule belongs to.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the category the rule files rows under.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the person who made the rule.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
