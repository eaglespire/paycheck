<?php

namespace App\Models;

use App\Enums\SubscriptionPlan;
use App\Enums\SubscriptionStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A business's subscription. Every business has exactly one.
 *
 * Only the card's brand, last four digits and expiry are kept. Paystack's
 * reusable card code and the subscription's email token are encrypted.
 *
 * @property int $id
 * @property string $ulid
 * @property int $business_id
 * @property SubscriptionPlan|null $plan
 * @property SubscriptionPlan|null $next_plan
 * @property SubscriptionStatus $status
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $trial_reminder_sent_at
 * @property Carbon|null $current_period_ends_at
 * @property Carbon|null $grace_ends_at
 * @property Carbon|null $cancelled_at
 * @property string|null $paystack_customer_code
 * @property string|null $paystack_subscription_code
 * @property string|null $paystack_email_token
 * @property string|null $paystack_authorization_code
 * @property string|null $card_brand
 * @property string|null $card_last4
 * @property string|null $card_expires
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Business $business
 */
#[Fillable([
    'plan', 'next_plan', 'status', 'trial_ends_at', 'trial_reminder_sent_at', 'current_period_ends_at', 'grace_ends_at', 'cancelled_at',
    'paystack_customer_code', 'paystack_subscription_code', 'paystack_email_token', 'paystack_authorization_code',
    'card_brand', 'card_last4', 'card_expires',
])]
#[Hidden(['paystack_email_token', 'paystack_authorization_code'])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory, HasUlids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'plan' => SubscriptionPlan::class,
            'next_plan' => SubscriptionPlan::class,
            'status' => SubscriptionStatus::class,
            'trial_ends_at' => 'datetime',
            'trial_reminder_sent_at' => 'datetime',
            'current_period_ends_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'paystack_email_token' => 'encrypted',
            'paystack_authorization_code' => 'encrypted',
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
     * Determine whether the business can add new work, rather than only view
     * and export what it has. Worked out from the dates, so access ends on
     * time even if the daily check runs late.
     */
    public function hasAccess(?CarbonInterface $at = null): bool
    {
        $at ??= now();

        return match ($this->status) {
            SubscriptionStatus::Trialing => $this->trial_ends_at?->isAfter($at) ?? false,
            SubscriptionStatus::Active => true,
            SubscriptionStatus::PastDue => $this->grace_ends_at?->isAfter($at) ?? false,
            SubscriptionStatus::Cancelled => $this->current_period_ends_at?->isAfter($at) ?? false,
            SubscriptionStatus::Expired => false,
        };
    }

    /**
     * Get the whole days left in the trial, or null when not on a trial.
     */
    public function trialDaysLeft(): ?int
    {
        if ($this->status !== SubscriptionStatus::Trialing || $this->trial_ends_at === null) {
            return null;
        }

        return max(0, (int) ceil(now()->diffInHours($this->trial_ends_at, false) / 24));
    }

    /**
     * Determine whether a paid month is still running, so a new plan or a
     * resumed subscription should start when it ends rather than now.
     */
    public function hasPaidTimeLeft(): bool
    {
        return in_array($this->status, [SubscriptionStatus::Active, SubscriptionStatus::Cancelled, SubscriptionStatus::PastDue], true)
            && ($this->current_period_ends_at?->isFuture() ?? false);
    }

    /**
     * Determine whether the owner can pay for a plan at Paystack's checkout:
     * during the trial, after access ended, or to pay with another card when
     * a renewal failed. A paid month still running is resumed instead.
     */
    public function canCheckOut(): bool
    {
        return match ($this->status) {
            SubscriptionStatus::Trialing, SubscriptionStatus::Expired, SubscriptionStatus::PastDue => true,
            SubscriptionStatus::Cancelled => ! $this->hasPaidTimeLeft(),
            SubscriptionStatus::Active => false,
        };
    }

    /**
     * Determine whether the owner can switch plans from the next billing date.
     */
    public function canChangePlan(): bool
    {
        return $this->status === SubscriptionStatus::Active
            && $this->hasPaidTimeLeft()
            && $this->paystack_authorization_code !== null;
    }

    /**
     * Determine whether there is a renewal to cancel.
     */
    public function canCancel(): bool
    {
        return in_array($this->status, [SubscriptionStatus::Active, SubscriptionStatus::PastDue], true);
    }

    /**
     * Determine whether a cancelled subscription can be turned back on before
     * its paid month ends, using the card already on file.
     */
    public function canResume(): bool
    {
        return $this->status === SubscriptionStatus::Cancelled
            && $this->hasPaidTimeLeft()
            && $this->paystack_authorization_code !== null;
    }

    /**
     * Determine whether Paystack has a subscription whose card can be changed.
     */
    public function canUpdateCard(): bool
    {
        return in_array($this->status, [SubscriptionStatus::Active, SubscriptionStatus::PastDue], true)
            && $this->paystack_subscription_code !== null;
    }

    /**
     * Get when a payment made now would start the paid month: when the trial
     * or a paid month already running ends, otherwise straight away.
     */
    public function nextPeriodStartsAt(): CarbonImmutable
    {
        $startsAt = CarbonImmutable::now();

        foreach ([$this->status === SubscriptionStatus::Trialing ? $this->trial_ends_at : null, $this->hasPaidTimeLeft() ? $this->current_period_ends_at : null] as $date) {
            if ($date !== null && $date->isAfter($startsAt)) {
                $startsAt = CarbonImmutable::instance($date);
            }
        }

        return $startsAt;
    }

    /**
     * Format a billing date for people to read, like "8 January 2027", in the
     * timezone they see.
     */
    public static function formatDate(?CarbonInterface $date): string
    {
        return $date === null ? '' : CarbonImmutable::instance($date)->setTimezone(config()->string('app.display_timezone'))->translatedFormat('j F Y');
    }

    /**
     * Get the card on file, like "Visa ··4081", or null when there isn't one.
     */
    public function cardLabel(): ?string
    {
        if ($this->card_last4 === null) {
            return null;
        }

        return trim(ucfirst((string) $this->card_brand).' ··'.$this->card_last4);
    }

    /**
     * Get the business the subscription pays for.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class)->withTrashed();
    }

    /**
     * Get the payments made for the subscription.
     *
     * @return HasMany<SubscriptionPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }
}
