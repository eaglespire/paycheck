<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Business;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * An accounting firm asking the owner of an existing business to link it.
 */
class StoreLinkRequestRequest extends FormRequest
{
    /**
     * Only the firm's owner can send requests.
     */
    public function authorize(): Response
    {
        return Gate::inspect('manageClients', $this->practice());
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
     * Only the address is asked for. Whether it has an account is never
     * checked here, so the response can't reveal who uses Paycheck.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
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
            'email.required' => __('Enter the business owner’s email address.'),
            'email.email' => __('Enter a valid email address.'),
        ];
    }

    /**
     * Get the accounting firm from the route.
     */
    public function practice(): Business
    {
        /** @var Business */
        return $this->route('business');
    }
}
