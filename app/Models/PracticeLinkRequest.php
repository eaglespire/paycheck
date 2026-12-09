<?php

namespace App\Models;

use App\Enums\LinkRequestStatus;
use Database\Factories\PracticeLinkRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An accounting firm's request to keep the books for a business already on
 * Paycheck. It is emailed to the business owner, who picks which of their
 * businesses to link, or declines.
 *
 * Like invitations, only a SHA-256 hash of the link's token is stored.
 *
 * @property int $id
 * @property string $ulid
 * @property int $practice_id
 * @property string $email
 * @property string $token_hash
 * @property int|null $requested_by_id
 * @property LinkRequestStatus $status
 * @property int|null $business_id
 * @property int|null $responded_by_id
 * @property Carbon|null $responded_at
 * @property Carbon $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Business $practice
 * @property-read User|null $requester
 * @property-read Business|null $business
 */
#[Fillable(['email', 'token_hash', 'requested_by_id', 'status', 'expires_at'])]
#[Hidden(['token_hash'])]
class PracticeLinkRequest extends Model
{
    /** @use HasFactory<PracticeLinkRequestFactory> */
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
            'status' => LinkRequestStatus::class,
            'responded_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Hash a plain token the way it is stored.
     */
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Find the request for a plain token from an emailed link.
     */
    public static function findByToken(string $token): ?self
    {
        return static::query()->where('token_hash', static::hashToken($token))->first();
    }

    /**
     * Determine whether the request is still waiting for an answer.
     */
    public function isPending(): bool
    {
        return $this->status === LinkRequestStatus::Pending;
    }

    /**
     * Determine whether the request's link has run out without an answer.
     */
    public function isExpired(): bool
    {
        return $this->isPending() && $this->expires_at->isPast();
    }

    /**
     * Determine whether the request can still be accepted or declined.
     */
    public function isOpen(): bool
    {
        return $this->isPending() && ! $this->isExpired();
    }

    /**
     * Determine whether the request was sent to the given user's email address.
     */
    public function isFor(User $user): bool
    {
        return mb_strtolower($user->email) === $this->email;
    }

    /**
     * Get the status to show: pending, expired, accepted or declined.
     */
    public function displayStatus(): string
    {
        return $this->isExpired() ? 'expired' : $this->status->value;
    }

    /**
     * Get the accounting firm that sent the request.
     *
     * @return BelongsTo<Business, $this>
     */
    public function practice(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'practice_id');
    }

    /**
     * Get the person at the firm who sent the request.
     *
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }

    /**
     * Get the business that was linked when the request was accepted.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
