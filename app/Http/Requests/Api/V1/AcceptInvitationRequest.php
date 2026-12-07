<?php

namespace App\Http\Requests\Api\V1;

use App\Models\BusinessInvitation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AcceptInvitationRequest extends FormRequest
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
     * The invitation must exist, be in date and be addressed to the signed-in user.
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

                $invitation = $this->invitation();

                if ($invitation === null || $invitation->isExpired()) {
                    $validator->errors()->add('token', __('This invitation is no longer valid. Ask the business owner to send a new one.'));
                } elseif (! $invitation->isFor($this->user())) {
                    $validator->errors()->add('token', __('This invitation was sent to a different email address.'));
                }
            },
        ];
    }

    /**
     * Find the invitation for the submitted token.
     */
    public function invitation(): ?BusinessInvitation
    {
        return once(fn (): ?BusinessInvitation => BusinessInvitation::findByToken($this->string('token')->value()));
    }
}
