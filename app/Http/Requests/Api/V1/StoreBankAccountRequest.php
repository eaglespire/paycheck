<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

/**
 * The bank and account number, as for a lookup, plus our own name for the account.
 */
class StoreBankAccountRequest extends LookUpBankAccountRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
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
            ...parent::messages(),
            'account_name.required' => __('Enter the name on the account.'),
        ];
    }

    /**
     * An account that is already on the business cannot be added twice.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $alreadyAdded = $this->business()->bankAccounts()
                    ->whereBelongsTo($this->bank())
                    ->where('account_number', $this->string('account_number')->value())
                    ->exists();

                if ($alreadyAdded) {
                    $validator->errors()->add('account_number', __('This account has already been added.'));
                }
            },
        ];
    }
}
