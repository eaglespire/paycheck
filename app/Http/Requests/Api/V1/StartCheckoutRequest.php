<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\SubscriptionPlan;
use App\Models\Business;
use App\Models\PaystackPlan;
use App\Models\Subscription;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * The owner choosing a plan to pay for on Paystack's checkout page.
 */
class StartCheckoutRequest extends FormRequest
{
    /**
     * Only the owner pays.
     */
    public function authorize(): Response
    {
        return Gate::inspect('manageBilling', $this->business());
    }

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
                    if (! $this->subscription()->canCheckOut()) {
                        $fail(__('You already have a plan. To switch, use Change plan instead.'));
                    } elseif (PaystackPlan::codeFor(SubscriptionPlan::from($value)) === null) {
                        $fail(__('This plan can’t be bought just yet. Please try again later.'));
                    }
                },
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'plan.required' => __('Choose a plan.'),
            'plan.enum' => __('Choose one of the plans shown.'),
        ];
    }

    /**
     * Get the plan chosen.
     */
    public function plan(): SubscriptionPlan
    {
        return SubscriptionPlan::from($this->string('plan')->value());
    }

    /**
     * Get the business from the route.
     */
    public function business(): Business
    {
        /** @var Business */
        return $this->route('business');
    }

    /**
     * Get the business's subscription.
     */
    public function subscription(): Subscription
    {
        return $this->business()->subscription()->sole();
    }
}
