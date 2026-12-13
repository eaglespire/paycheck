<?php

namespace App\Models;

use App\Enums\CategoryKind;
use App\Enums\TransactionDirection;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A business's own label for a kind of money movement, such as "Sales" or "Rent".
 *
 * @property int $id
 * @property string $ulid
 * @property int $business_id
 * @property string $name
 * @property CategoryKind $kind
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Business $business
 */
#[Fillable(['name', 'kind', 'archived_at'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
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
            'kind' => CategoryKind::class,
            'archived_at' => 'datetime',
        ];
    }

    /**
     * Only include categories that have not been archived.
     *
     * @param  Builder<Category>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * Determine whether the category has been archived.
     */
    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * Get the business the category belongs to.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the transactions in this category.
     *
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Get the remembered rules that file rows under this category.
     *
     * @return HasMany<CategoryRule, $this>
     */
    public function rules(): HasMany
    {
        return $this->hasMany(CategoryRule::class);
    }

    /**
     * Determine whether the category can hold money moving this way.
     * Income is only money in and expenses only money out; transfers and
     * financing go either way.
     */
    public function fits(TransactionDirection $direction): bool
    {
        return match ($this->kind) {
            CategoryKind::Income => $direction === TransactionDirection::Credit,
            CategoryKind::Expense => $direction === TransactionDirection::Debit,
            CategoryKind::Transfer, CategoryKind::Financing => true,
        };
    }

    /**
     * Explain which way money in this category must move, for when a row doesn't fit.
     */
    public function fitMessage(): string
    {
        return $this->kind === CategoryKind::Income
            ? __('“:name” is an income category, so it’s only for money in.', ['name' => $this->name])
            : __('“:name” is an expense category, so it’s only for money out.', ['name' => $this->name]);
    }
}
