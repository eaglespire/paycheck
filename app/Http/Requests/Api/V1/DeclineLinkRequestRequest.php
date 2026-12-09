<?php

namespace App\Http\Requests\Api\V1;

use App\Models\PracticeLinkRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Answering an accounting firm's link request with the token from its email.
 */
class DeclineLinkRequestRequest extends FormRequest
{
    /**
     * Anyone signed in may try; the token and email checks happen in validation.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * The request must exist, still be open and be addressed to the signed-in user.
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

                $linkRequest = $this->linkRequest();

                if ($linkRequest === null || ! $linkRequest->isOpen()) {
                    $validator->errors()->add('token', __('This request is no longer open. Ask the accounting firm to send a new one.'));
                } elseif (! $linkRequest->isFor($this->user())) {
                    $validator->errors()->add('token', __('This request was sent to a different email address.'));
                }
            },
        ];
    }

    /**
     * Find the link request for the submitted token.
     */
    public function linkRequest(): ?PracticeLinkRequest
    {
        return once(fn (): ?PracticeLinkRequest => PracticeLinkRequest::findByToken($this->string('token')->value()));
    }
}
