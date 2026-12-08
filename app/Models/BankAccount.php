<?php

namespace App\Models;

use Database\Factories\BankAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A business's account at a bank in config/banks.php.
 *
 * @property int $id
 * @property string $ulid
 * @property int $business_id
 * @property string $bank
 * @property string $account_name
 * @property string $account_number
 * @property string $currency
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Business $business
 */
#[Fillable(['bank', 'account_name', 'account_number', 'currency'])]
class BankAccount extends Model
{
    /** @use HasFactory<BankAccountFactory> */
    use HasFactory, HasUlids, SoftDeletes;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'currency' => 'NGN',
    ];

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
     * Get the bank's display name from config, falling back to the stored key.
     */
    public function bankName(): string
    {
        return config()->string("banks.{$this->bank}.name", $this->bank);
    }

    /**
     * Get the account number grouped for reading aloud, like "0123 456 789".
     */
    public function formattedAccountNumber(): string
    {
        if (strlen($this->account_number) !== 10) {
            return $this->account_number;
        }

        return substr($this->account_number, 0, 4).' '.substr($this->account_number, 4, 3).' '.substr($this->account_number, 7);
    }

    /**
     * Determine whether StatementIQ can read this bank's PDF statements yet.
     */
    public function supportsStatementImport(): bool
    {
        return config()->boolean("banks.{$this->bank}.statement_import", false);
    }

    /**
     * Get the business that owns the account.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the statements and other files uploaded for this account.
     *
     * @return HasMany<Upload, $this>
     */
    public function uploads(): HasMany
    {
        return $this->hasMany(Upload::class);
    }

    /**
     * Get the money that moved in and out of this account.
     *
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
