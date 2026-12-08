<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Bank;
use App\Models\Business;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBankAccountRequest extends FormRequest
{
    /**
     * Only the owner and the accountant can add bank accounts.
     */
    public function authorize(): Response
    {
        return Gate::inspect('manageBankAccounts', $this->business());
    }

    /**
     * Accept account numbers typed with spaces or dashes, like "0123 456 789".
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('account_number'))) {
            $this->merge(['account_number' => preg_replace('/[\s-]+/', '', $this->input('account_number'))]);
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
            'bank' => [
                'required',
                'string',
                Rule::exists('banks', 'slug')
                    ->where('is_active', true)
                    ->whereNotIn('slug', config()->array('banks.hidden')),
            ],
            'account_number' => ['required', 'string', 'digits:10'],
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
            'bank.required' => __('Choose the bank.'),
            'bank.exists' => __('Choose a bank from the list.'),
            'account_number.required' => __('Enter the 10-digit account number.'),
            'account_number.digits' => __('Enter the 10-digit account number.'),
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

    /**
     * Get the chosen bank. Only call this once validation has passed.
     */
    public function bank(): Bank
    {
        return once(fn (): Bank => Bank::query()->where('slug', $this->string('bank')->value())->sole());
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
