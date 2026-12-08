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
 * A business's account at a bank. The account holds money in its bank's
 * currency: a Zenith Bank (USD) account holds US dollars.
 *
 * @property int $id
 * @property string $ulid
 * @property int $business_id
 * @property int $bank_id
 * @property string $account_name
 * @property string|null $verified_account_name
 * @property Carbon|null $name_verified_at
 * @property string $account_number
 * @property string $currency
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Business $business
 * @property-read Bank $bank
 */
#[Fillable(['bank_id', 'account_name', 'verified_account_name', 'name_verified_at', 'account_number', 'currency'])]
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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name_verified_at' => 'datetime',
        ];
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
     * Get a short label for the audit log, like "GTBank ··6789". Only the last
     * four digits are kept.
     */
    public function auditLabel(): string
    {
        return $this->bank->displayName().' ··'.substr($this->account_number, -4);
    }

    /**
     * Determine whether the bank confirmed the name on this account through Paystack.
     */
    public function isNameVerified(): bool
    {
        return $this->name_verified_at !== null && $this->verified_account_name !== null;
    }

    /**
     * Get the bank the account is held at.
     *
     * @return BelongsTo<Bank, $this>
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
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
