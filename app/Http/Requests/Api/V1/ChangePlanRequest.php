<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\SubscriptionPlan;
use App\Models\PaystackPlan;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * The owner switching plans from the next billing date.
 */
class ChangePlanRequest extends StartCheckoutRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'plan' => [
                'bail',
                'required',
                Rule::enum(SubscriptionPlan::class)->only(SubscriptionPlan::available()),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $subscription = $this->subscription();
                    $plan = SubscriptionPlan::from($value);

                    if (! $subscription->canChangePlan()) {
                        $fail(__('You can change plan while your subscription is active.'));
                    } elseif ($plan === $subscription->plan && $subscription->next_plan === null) {
                        $fail(__('You’re already on the :plan plan.', ['plan' => $plan->label()]));
                    } elseif ($plan === $subscription->next_plan) {
                        $fail(__('You’re already switching to the :plan plan.', ['plan' => $plan->label()]));
                    } elseif (PaystackPlan::codeFor($plan) === null) {
                        $fail(__('This plan can’t be bought just yet. Please try again later.'));
                    }
                },
            ],
        ];
    }
}
