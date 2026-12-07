<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Business;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * The owner removing someone, or a member leaving.
 *
 * Leaving cuts off your own access at once, so it needs your password. That
 * stops an accidental click or someone using an unlocked device.
 */
class RemoveMemberRequest extends FormRequest
{
    /**
     * Members may remove themselves; only the owner may remove other people.
     */
    public function authorize(): Response
    {
        return Gate::inspect($this->isLeaving() ? 'leave' : 'manageMembers', $this->business());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if (! $this->isLeaving()) {
            return [];
        }

        return [
            'password' => ['required', 'string', 'current_password:sanctum'],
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
            'password.required' => __('Enter your password to leave the business.'),
            'password.current_password' => __('That password is incorrect.'),
        ];
    }

    /**
     * Determine whether the signed-in user is removing themselves.
     */
    public function isLeaving(): bool
    {
        return $this->user()?->is($this->member()) ?? false;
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
     * Get the member being removed from the route.
     */
    public function member(): User
    {
        /** @var User */
        return $this->route('user');
    }
}
