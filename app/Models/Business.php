<?php

namespace App\Models;

use App\Enums\BusinessRole;
use App\Enums\BusinessType;
use App\Enums\SubscriptionPlan;
use App\Enums\UploadStatus;
use App\Enums\UploadType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\BusinessFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ulid
 * @property BusinessType $type
 * @property string $name
 * @property string|null $rc_number
 * @property string|null $tin
 * @property bool $is_professional_services
 * @property int $financial_year_start_month
 * @property int|null $practice_id
 * @property Carbon|null $practice_linked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Membership|null $membership
 * @property-read Business|null $practice
 * @property-read Subscription|null $subscription
 */
#[Fillable(['type', 'name', 'rc_number', 'tin', 'is_professional_services', 'financial_year_start_month'])]
class Business extends Model
{
    /** @use HasFactory<BusinessFactory> */
    use HasFactory, HasUlids, SoftDeletes;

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
            'type' => BusinessType::class,
            'is_professional_services' => 'boolean',
            'financial_year_start_month' => 'integer',
            'practice_linked_at' => 'datetime',
        ];
    }

    /**
     * Get the first and last day of the financial year that contains the given
     * day (today in Lagos time by default).
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function financialYear(?CarbonInterface $day = null): array
    {
        $day = CarbonImmutable::instance($day ?? now())->setTimezone(config()->string('app.display_timezone'));

        $start = $day->setDate($day->year, $this->financial_year_start_month, 1)->startOfDay();

        if ($start->isAfter($day)) {
            $start = $start->subYear();
        }

        return [$start, $start->addYear()->subDay()];
    }

    /**
     * Determine whether the business could qualify as a small company for tax.
     * Professional services firms are excluded whatever their turnover.
     */
    public function canClaimSmallCompanyExemption(): bool
    {
        return ! $this->is_professional_services;
    }

    /**
     * Get the people who belong to the business, with their role.
     *
     * @return BelongsToMany<User, $this, Membership, 'membership'>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(Membership::class)
            ->as('membership')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Get the people in the business in display order: the owner first, then by name.
     *
     * @return BelongsToMany<User, $this, Membership, 'membership'>
     */
    public function members(): BelongsToMany
    {
        return $this->users()
            ->orderByRaw('business_user.role = ? desc', [BusinessRole::Owner->value])
            ->orderBy('users.name')
            ->orderBy('users.id');
    }

    /**
     * Get the pending invitations to join the business.
     *
     * @return HasMany<BusinessInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(BusinessInvitation::class);
    }

    /**
     * Get the accounting practice that manages this business.
     *
     * @return BelongsTo<Business, $this>
     */
    public function practice(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'practice_id');
    }

    /**
     * Determine whether this is an accounting practice, which can manage client businesses.
     */
    public function isPractice(): bool
    {
        return $this->type === BusinessType::Practice;
    }

    /**
     * Determine whether the business's access is paid for by the accounting
     * practice that manages it, because the practice's own trial or plan is running.
     */
    public function isCoveredByPractice(): bool
    {
        return $this->practice?->subscription?->hasAccess() ?? false;
    }

    /**
     * Get a practice's clients for listing, by name, with what's needed to
     * show their owner and plan without a query per client.
     *
     * @return Collection<int, Business>
     */
    public static function forClientList(Business $practice): Collection
    {
        $practice->loadMissing('subscription');

        return $practice->clients()
            ->with(['subscription', 'users' => fn (BelongsToMany $query) => $query->wherePivot('role', BusinessRole::Owner)])
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->each(fn (Business $client) => $client->setRelation('practice', $practice));
    }

    /**
     * Get the client businesses managed by this accounting practice.
     *
     * @return HasMany<Business, $this>
     */
    public function clients(): HasMany
    {
        return $this->hasMany(Business::class, 'practice_id');
    }

    /**
     * Get the requests this accounting firm has sent to link businesses that
     * are already on Paycheck.
     *
     * @return HasMany<PracticeLinkRequest, $this>
     */
    public function linkRequests(): HasMany
    {
        return $this->hasMany(PracticeLinkRequest::class, 'practice_id');
    }

    /**
     * Get the business's own transaction categories.
     *
     * @return HasMany<Category, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /**
     * Get the business's remembered rules for categorising rows.
     *
     * @return HasMany<CategoryRule, $this>
     */
    public function categoryRules(): HasMany
    {
        return $this->hasMany(CategoryRule::class);
    }

    /**
     * Get the business's bank accounts.
     *
     * @return HasMany<BankAccount, $this>
     */
    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class);
    }

    /**
     * Get the business's owner, or null if their account was deleted.
     */
    public function owner(): ?User
    {
        if ($this->relationLoaded('users')) {
            return $this->users->first(fn (User $user): bool => $user->membership?->role === BusinessRole::Owner);
        }

        return $this->users()->wherePivot('role', BusinessRole::Owner)->first();
    }

    /**
     * Get the business's subscription. Every business has one, made when the
     * business is created.
     *
     * @return HasOne<Subscription, $this>
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    /**
     * Get the payments made for the business's subscription, newest first.
     *
     * @return HasMany<SubscriptionPayment, $this>
     */
    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    /**
     * Determine whether the business can add new work: its own trial or plan
     * allows it, or the accounting practice that manages it pays. Otherwise
     * the business is read-only: it can view and export only.
     */
    public function hasActiveSubscription(): bool
    {
        return ($this->subscription?->hasAccess() ?? false) || $this->isCoveredByPractice();
    }

    /**
     * Get how many bank statements the business can upload each calendar
     * month, or null when there's no limit.
     *
     * A trial gets the Starter plan's allowance. A client whose only access
     * comes from its accounting firm has no limit of its own for now.
     */
    public function statementUploadsPerMonth(): ?int
    {
        $subscription = $this->subscription;

        if ($subscription === null || ! $subscription->hasAccess()) {
            return null;
        }

        return ($subscription->plan ?? SubscriptionPlan::Starter)->limit('statement_conversions_per_month');
    }

    /**
     * Count the bank statements uploaded this calendar month (Lagos time).
     *
     * Statements that couldn't be read don't count. Deleted ones do, so
     * deleting and uploading again doesn't get around the limit.
     */
    public function statementUploadsThisMonth(): int
    {
        $monthStart = CarbonImmutable::now(config()->string('app.display_timezone'))
            ->startOfMonth()
            ->setTimezone(config()->string('app.timezone'));

        return $this->uploads()
            ->withTrashed()
            ->where('type', UploadType::BankStatement)
            ->where('status', '!=', UploadStatus::Failed)
            ->where('created_at', '>=', $monthStart)
            ->count();
    }

    /**
     * Get the audit log entries recorded for the business.
     *
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Get the files uploaded to the business, such as bank statements.
     *
     * @return HasMany<Upload, $this>
     */
    public function uploads(): HasMany
    {
        return $this->hasMany(Upload::class);
    }

    /**
     * Get the money that moved in and out of the business's bank accounts.
     *
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
