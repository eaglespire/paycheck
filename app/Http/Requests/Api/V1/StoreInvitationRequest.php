<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\BusinessRole;
use App\Models\Business;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreInvitationRequest extends FormRequest
{
    /**
     * Only the owner can invite people.
     */
    public function authorize(): Response
    {
        return Gate::inspect('manageMembers', $this->business());
    }

    /**
     * Compare email addresses in lower case.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($this->business()->users()->where('email', $value)->exists()) {
                        $fail(__('This person is already a member of the business.'));
                    }
                },
            ],
            'role' => ['required', Rule::enum(BusinessRole::class)->only(BusinessRole::assignable())],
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
            'role.enum' => __('Choose Staff or Accountant.'),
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
}
