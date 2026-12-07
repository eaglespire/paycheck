<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateMemberRequest extends FormRequest
{
    /**
     * Only the owner can change roles.
     */
    public function authorize(): Response
    {
        return Gate::inspect('manageMembers', $this->business());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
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
     * The owner keeps their role.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->member()->roleIn($this->business()) === BusinessRole::Owner) {
                    $validator->errors()->add('role', __('The owner’s role cannot be changed.'));
                }
            },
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
     * Get the member being changed from the route.
     */
    public function member(): User
    {
        /** @var User */
        return $this->route('user');
    }
}
