<?php

namespace App\Models;

use App\Enums\SubscriptionPlan;
use Database\Factories\SubscriptionPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A payment for a subscription: the first month bought at checkout, or a
 * monthly renewal Paystack charged. Amounts are in kobo.
 *
 * @property int $id
 * @property string $ulid
 * @property int $business_id
 * @property int $subscription_id
 * @property int|null $user_id
 * @property SubscriptionPlan $plan
 * @property string $reference
 * @property int $amount_kobo
 * @property string $currency
 * @property string $purpose
 * @property string $status
 * @property Carbon|null $paid_at
 * @property string|null $card_brand
 * @property string|null $card_last4
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Subscription $subscription
 * @property-read User|null $user
 */
#[Fillable(['business_id', 'user_id', 'plan', 'reference', 'amount_kobo', 'currency', 'purpose', 'status', 'paid_at', 'card_brand', 'card_last4'])]
class SubscriptionPayment extends Model
{
    /** @use HasFactory<SubscriptionPaymentFactory> */
    use HasFactory, HasUlids;

    public const PURPOSE_FIRST_PAYMENT = 'first_payment';

    public const PURPOSE_RENEWAL = 'renewal';

    public const STATUS_PENDING = 'pending';

    public const STATUS_SUCCESS = 'success';

    public const STATUS_FAILED = 'failed';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'plan' => SubscriptionPlan::class,
            'amount_kobo' => 'integer',
            'paid_at' => 'datetime',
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
     * Determine whether the money was received.
     */
    public function isPaid(): bool
    {
        return $this->status === self::STATUS_SUCCESS;
    }

    /**
     * Get the subscription the payment was for.
     *
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * Get the person who started the payment, or null for renewals.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
