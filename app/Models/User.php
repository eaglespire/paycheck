<?php

namespace App\Models;

use App\Enums\BusinessRole;
use App\Enums\BusinessType;
use App\Notifications\Auth\QueuedResetPassword;
use App\Notifications\Auth\QueuedVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

/**
 * Deleted users are soft deleted: they can no longer sign in or use their API
 * tokens, but stay on record and keep their email address taken.
 *
 * @property int $id
 * @property string $ulid
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Membership|null $membership Set when loaded through a business's users relation.
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUlids, Notifiable, SoftDeletes;

    /**
     * Get the columns that should receive a unique identifier.
     *
     * The ULID is the public identifier; the numeric id stays internal.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    /**
     * Get the businesses the user belongs to, with their role in each.
     *
     * @return BelongsToMany<Business, $this, Membership, 'membership'>
     */
    public function businesses(): BelongsToMany
    {
        return $this->belongsToMany(Business::class)
            ->using(Membership::class)
            ->as('membership')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Get the user's role in the given business, or null if they have no access.
     *
     * Members of the accounting practice that manages a business work in it
     * as its accountant. Someone who is also a member directly keeps their own
     * role when it is higher.
     */
    public function roleIn(Business $business): ?BusinessRole
    {
        $directRole = $this->businesses()
            ->whereKey($business->getKey())
            ->first()
            ?->membership
            ?->role;

        if (in_array($directRole, [BusinessRole::Owner, BusinessRole::Accountant], true)) {
            return $directRole;
        }

        return $this->isInPracticeOf($business) ? BusinessRole::Accountant : $directRole;
    }

    /**
     * Determine whether the user belongs to the accounting practice that manages the business.
     */
    public function isInPracticeOf(Business $business): bool
    {
        return $business->practice_id !== null
            && $this->businesses()->whereKey($business->practice_id)->exists();
    }

    /**
     * Get the client businesses the user can work in through the accounting
     * practices they belong to.
     *
     * @return Builder<Business>
     */
    public function practiceClients(): Builder
    {
        return Business::query()->whereIn('practice_id', $this->businesses()
            ->where('businesses.type', BusinessType::Practice)
            ->select('businesses.id'));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    /**
     * Queue the email verification link instead of sending it during the request.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new QueuedVerifyEmail);
    }

    /**
     * Queue the password reset link instead of sending it during the request.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new QueuedResetPassword($token));
    }

    /**
     * Get the first word of the user's name, for friendly greetings.
     */
    public function firstName(): string
    {
        return Str::of($this->name)->trim()->before(' ')->toString();
    }
}
