<?php

namespace App\Services\Billing;

use App\Enums\SubscriptionPlan;
use App\Integrations\Paystack\PaystackClient;
use App\Models\PaystackPlan;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use RuntimeException;

/**
 * Make sure Paystack has a monthly plan for each plan businesses can choose,
 * at today's price, in the current test or live mode.
 *
 * Paystack plans are never changed: a new price gets a new Paystack plan, and
 * existing subscriptions stay on the old price until they change plan.
 */
class SyncPaystackPlans
{
    public function __construct(private PaystackClient $paystack) {}

    /**
     * @return list<SubscriptionPlan> The plans created on Paystack.
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function handle(): array
    {
        $created = [];

        foreach (SubscriptionPlan::available() as $plan) {
            if (PaystackPlan::codeFor($plan) !== null) {
                continue;
            }

            $code = $this->paystack->createPlan(config('app.name').' '.$plan->label(), $plan->chargeKobo(), PaystackPlan::INTERVAL);

            if ($code === '') {
                throw new RuntimeException("Paystack did not return a plan code for {$plan->value}.");
            }

            PaystackPlan::create([
                'plan' => $plan,
                'amount_kobo' => $plan->chargeKobo(),
                'interval' => PaystackPlan::INTERVAL,
                'mode' => PaystackPlan::currentMode(),
                'paystack_plan_code' => $code,
            ]);

            $created[] = $plan;
        }

        return $created;
    }
}
