<?php

namespace App\Models;

use App\Enums\BusinessRole;
use Database\Factories\BusinessInvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A pending invitation for someone to join a business.
 *
 * Only a SHA-256 hash of the link's token is stored, so a database leak does
 * not hand out working invitation links.
 *
 * @property int $id
 * @property string $ulid
 * @property int $business_id
 * @property string $email
 * @property BusinessRole $role
 * @property string $token_hash
 * @property int|null $invited_by_id
 * @property Carbon $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Business $business
 * @property-read User|null $inviter
 */
#[Fillable(['email', 'role', 'token_hash', 'invited_by_id', 'expires_at'])]
#[Hidden(['token_hash'])]
class BusinessInvitation extends Model
{
    /** @use HasFactory<BusinessInvitationFactory> */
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
            'role' => BusinessRole::class,
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Hash a plain invitation token the way it is stored.
     */
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Find the invitation for a plain token from an invitation link.
     */
    public static function findByToken(string $token): ?self
    {
        return static::query()->where('token_hash', static::hashToken($token))->first();
    }

    /**
     * Determine whether the invitation link has expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * Determine whether the invitation was sent to the given user's email address.
     */
    public function isFor(User $user): bool
    {
        return mb_strtolower($user->email) === $this->email;
    }

    /**
     * Get the business the invitation is for.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the member who sent the invitation.
     *
     * @return BelongsTo<User, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_id');
    }
}
