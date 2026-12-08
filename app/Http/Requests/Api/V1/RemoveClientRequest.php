<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Business;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Ending the link between an accounting practice and a client, from either
 * side: the practice's owner dropping a client, or the business's owner
 * removing the practice.
 *
 * Everyone in the practice loses access straight away, so it needs the
 * owner's password. That stops an accidental click or someone using an
 * unlocked device.
 */
class RemoveClientRequest extends FormRequest
{
    /**
     * The practice's owner can drop a client; the business's owner can remove the practice.
     */
    public function authorize(): Response
    {
        return $this->route('client') instanceof Business
            ? Gate::inspect('manageClients', $this->route('business'))
            : Gate::inspect('removePractice', $this->client());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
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
            'password.required' => __('Enter your password to confirm.'),
            'password.current_password' => __('That password is incorrect.'),
        ];
    }

    /**
     * Get the client business: the {client} in the route, or the {business} itself.
     */
    public function client(): Business
    {
        /** @var Business */
        return $this->route('client') ?? $this->route('business');
    }
}
