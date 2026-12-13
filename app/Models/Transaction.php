<?php

namespace App\Models;

use App\Enums\CategorySource;
use App\Enums\TransactionDirection;
use App\Enums\TransactionSource;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

/**
 * Money that moved in or out of a bank account.
 *
 * The amount is always positive; the direction gives the sign. Deleted
 * transactions are soft deleted so income is never lost from the record.
 *
 * Money moved between two of the business's own accounts is a pair of
 * rows, one out and one in, that point at each other.
 *
 * @property int $id
 * @property string $ulid
 * @property int $business_id
 * @property int $bank_account_id
 * @property int|null $upload_id
 * @property int|null $category_id
 * @property CategorySource|null $category_source
 * @property int|null $suggested_category_id
 * @property int|null $matched_transaction_id
 * @property TransactionDirection $direction
 * @property int $amount_kobo
 * @property int|null $balance_after_kobo
 * @property Carbon $transacted_on
 * @property Carbon|null $value_date
 * @property string $narration
 * @property string|null $reference
 * @property string|null $counterparty_name
 * @property TransactionSource $source
 * @property string $fingerprint
 * @property Carbon|null $corrected_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Business $business
 * @property-read BankAccount $bankAccount
 * @property-read Upload|null $upload
 * @property-read Category|null $category
 * @property-read Category|null $suggestedCategory
 * @property-read Transaction|null $matchedTransaction
 */
#[Fillable([
    'bank_account_id', 'upload_id', 'category_id', 'category_source', 'direction', 'amount_kobo', 'balance_after_kobo',
    'transacted_on', 'value_date', 'narration', 'reference', 'counterparty_name', 'source',
])]
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory, HasUlids, SoftDeletes;

    /**
     * Keep the fingerprint in step with the details it is built from.
     */
    protected static function booted(): void
    {
        static::saving(function (Transaction $transaction): void {
            $transaction->fingerprint = $transaction->computeFingerprint();
        });
    }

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
            'category_source' => CategorySource::class,
            'source' => TransactionSource::class,
            'amount_kobo' => 'integer',
            'balance_after_kobo' => 'integer',
            'transacted_on' => 'date',
            'value_date' => 'date',
            'corrected_at' => 'datetime',
        ];
    }

    /**
     * Format kobo as naira with kobo shown, like "₦12,500.00" or "-₦3,000.50".
     */
    public static function formatNaira(int $kobo): string
    {
        return (string) Number::currency($kobo / 100, 'NGN', 'en_NG', 2);
    }

    /**
     * Build the hash used to spot the same transaction in two overlapping statements.
     *
     * Two transactions with the same fingerprint are only likely duplicates:
     * two genuine sales can match exactly, so a person must confirm before one
     * is removed.
     */
    public function computeFingerprint(): string
    {
        return hash('sha256', implode('|', [
            $this->bank_account_id,
            $this->transacted_on->toDateString(),
            $this->direction->value,
            $this->amount_kobo,
            $this->balance_after_kobo ?? '',
            mb_strtolower(trim($this->reference ?? '')),
        ]));
    }

    /**
     * Get the business the transaction belongs to.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the bank account the money moved through.
     *
     * @return BelongsTo<BankAccount, $this>
     */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    /**
     * Get the uploaded statement the transaction was read from, if any.
     *
     * @return BelongsTo<Upload, $this>
     */
    public function upload(): BelongsTo
    {
        return $this->belongsTo(Upload::class);
    }

    /**
     * Get the category the transaction is filed under, if it has one yet.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the category the AI suggested, until someone confirms one.
     *
     * @return BelongsTo<Category, $this>
     */
    public function suggestedCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'suggested_category_id');
    }

    /**
     * Get the other half of a transfer between the business's own accounts.
     *
     * @return BelongsTo<Transaction, $this>
     */
    public function matchedTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'matched_transaction_id');
    }
}
