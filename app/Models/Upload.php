<?php

namespace App\Models;

use App\Enums\UploadStatus;
use App\Enums\UploadType;
use Database\Factories\UploadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A file a member uploaded, such as a bank statement PDF.
 *
 * Files live on a private disk. The period and balance columns are only
 * filled for bank statements. Uploads are soft deleted, so every transaction
 * can still be traced back to the statement it came from.
 *
 * @property int $id
 * @property string $ulid
 * @property int $business_id
 * @property int|null $bank_account_id
 * @property int|null $uploaded_by_id
 * @property UploadType $type
 * @property UploadStatus $status
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size_bytes
 * @property string $sha256
 * @property string|null $failure_reason
 * @property Carbon|null $processed_at
 * @property Carbon|null $period_start
 * @property Carbon|null $period_end
 * @property int|null $opening_balance_kobo
 * @property int|null $closing_balance_kobo
 * @property array<string, mixed>|null $reading_summary
 * @property string|null $ai_model
 * @property int|null $ai_input_tokens
 * @property int|null $ai_output_tokens
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Business $business
 * @property-read BankAccount|null $bankAccount
 * @property-read User|null $uploader
 */
#[Fillable([
    'bank_account_id', 'uploaded_by_id', 'type', 'status', 'disk', 'path', 'original_name', 'mime_type',
    'size_bytes', 'sha256', 'failure_reason', 'processed_at', 'period_start', 'period_end',
    'opening_balance_kobo', 'closing_balance_kobo',
])]
class Upload extends Model
{
    /** @use HasFactory<UploadFactory> */
    use HasFactory, HasUlids, SoftDeletes;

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
            'type' => UploadType::class,
            'status' => UploadStatus::class,
            'size_bytes' => 'integer',
            'processed_at' => 'datetime',
            'period_start' => 'date',
            'period_end' => 'date',
            'opening_balance_kobo' => 'integer',
            'closing_balance_kobo' => 'integer',
            'reading_summary' => 'array',
            'ai_input_tokens' => 'integer',
            'ai_output_tokens' => 'integer',
        ];
    }

    /**
     * Determine whether the file is still waiting to be read or being read.
     */
    public function isBeingRead(): bool
    {
        return in_array($this->status, [UploadStatus::Pending, UploadStatus::Processing], true);
    }

    /**
     * Determine whether the file was read, even if something needs checking.
     */
    public function wasRead(): bool
    {
        return in_array($this->status, [UploadStatus::Completed, UploadStatus::NeedsReview], true);
    }

    /**
     * Get one value from what reading the statement found, such as
     * "balance_check.result". Null before the statement is read.
     */
    public function summary(string $key): mixed
    {
        return data_get($this->reading_summary, $key);
    }

    /**
     * Get the business the file was uploaded to.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the bank account the file is for, once it is known.
     *
     * @return BelongsTo<BankAccount, $this>
     */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    /**
     * Get the member who uploaded the file.
     *
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }

    /**
     * Get the transactions read from the file.
     *
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
