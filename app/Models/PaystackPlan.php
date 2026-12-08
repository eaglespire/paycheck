<?php

namespace App\Models;

use App\Enums\SubscriptionPlan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The Paystack plan made for one of our plans at one price, in test or live
 * mode. Created by "php artisan billing:sync-plans".
 *
 * @property int $id
 * @property SubscriptionPlan $plan
 * @property int $amount_kobo
 * @property string $interval
 * @property string $mode
 * @property string $paystack_plan_code
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['plan', 'amount_kobo', 'interval', 'mode', 'paystack_plan_code'])]
class PaystackPlan extends Model
{
    public const INTERVAL = 'monthly';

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
        ];
    }

    /**
     * Get whether the Paystack secret key in use is a test or a live key.
     */
    public static function currentMode(): string
    {
        return str_starts_with((string) config('services.paystack.secret_key'), 'sk_live_') ? 'live' : 'test';
    }

    /**
     * Get the Paystack plan code for a plan at today's price, or null when
     * "billing:sync-plans" hasn't been run since the price was set.
     */
    public static function codeFor(SubscriptionPlan $plan): ?string
    {
        return self::query()
            ->where('plan', $plan)
            ->where('amount_kobo', $plan->chargeKobo())
            ->where('interval', self::INTERVAL)
            ->where('mode', self::currentMode())
            ->value('paystack_plan_code');
    }

    /**
     * Get our plan for a Paystack plan code, or null when we didn't make it.
     */
    public static function planFor(?string $paystackPlanCode): ?SubscriptionPlan
    {
        if ($paystackPlanCode === null) {
            return null;
        }

        return self::query()->where('paystack_plan_code', $paystackPlanCode)->first()?->plan;
    }
}
