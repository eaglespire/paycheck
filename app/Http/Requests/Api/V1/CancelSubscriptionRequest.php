<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Business;
use App\Models\Subscription;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * The owner cancelling the subscription.
 *
 * Cancelling ends the business's access once the paid month is over, so it
 * needs the owner's password. That stops an accidental click or someone
 * using an unlocked device.
 */
class CancelSubscriptionRequest extends FormRequest
{
    /**
     * Only the owner can cancel.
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
            'password' => [
                'bail',
                'required',
                'string',
                'current_password:sanctum',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $this->subscription()->canCancel()) {
                        $fail(__('There’s no renewal to cancel.'));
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
            'password.required' => __('Enter your password to cancel the subscription.'),
            'password.current_password' => __('That password is incorrect.'),
        ];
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
