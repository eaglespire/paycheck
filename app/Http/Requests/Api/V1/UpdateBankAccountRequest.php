<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Business;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Renaming a bank account. The bank and account number cannot be changed.
 */
class UpdateBankAccountRequest extends FormRequest
{
    /**
     * Only the owner and the accountant can rename bank accounts.
     */
    public function authorize(): Response
    {
        return Gate::inspect('manageBankAccounts', $this->business());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'account_name' => ['required', 'string', 'max:255'],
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
            'account_name.required' => __('Enter the name on the account.'),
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
