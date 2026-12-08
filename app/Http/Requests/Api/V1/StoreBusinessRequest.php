<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\BusinessType;
use App\Models\Business;
use App\Rules\CacNumber;
use App\Rules\TaxId;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBusinessRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Business::class) ?? false;
    }

    /**
     * Write the CAC number and TIN the standard way before checking them,
     * so "rc-1234567" and "1234 5678 0001" are accepted and stored tidily.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(array_filter([
            'rc_number' => is_string($this->input('rc_number')) ? CacNumber::normalize($this->input('rc_number')) : null,
            'tin' => is_string($this->input('tin')) ? TaxId::normalize($this->input('tin')) : null,
        ], fn (?string $value): bool => $value !== null));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(BusinessType::class)],
            'is_professional_services' => ['required', 'boolean'],
            'financial_year_start_month' => ['required', 'integer', 'between:1,12'],
            'rc_number' => ['nullable', 'string', 'max:20', new CacNumber],
            'tin' => ['nullable', 'string', 'max:20', new TaxId],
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
            'financial_year_start_month.between' => __('Choose a month between January and December.'),
        ];
    }
}
