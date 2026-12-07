<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\BusinessType;
use App\Models\Business;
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
            'rc_number' => ['nullable', 'string', 'max:20'],
            'tin' => ['nullable', 'string', 'max:20', 'regex:/^[0-9-]+$/'],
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
            'tin.regex' => __('The TIN may only contain numbers and dashes.'),
            'financial_year_start_month.between' => __('Choose a month between January and December.'),
        ];
    }
}
