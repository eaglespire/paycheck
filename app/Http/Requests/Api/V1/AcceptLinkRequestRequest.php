<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\BusinessRole;
use App\Enums\BusinessType;
use App\Models\Business;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

/**
 * Accepting an accounting firm's link request for one of the user's businesses.
 */
class AcceptLinkRequestRequest extends DeclineLinkRequestRequest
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
            'business' => ['required', 'string', 'max:26'],
        ];
    }

    /**
     * As well as the token checks, the chosen business must be one the user owns.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            ...parent::after(),
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->business() === null) {
                    $validator->errors()->add('business', __('Choose one of the businesses you own.'));
                }
            },
        ];
    }

    /**
     * Find the chosen business among those the user owns. Accounting firms
     * can't be clients, so they're never offered.
     */
    public function business(): ?Business
    {
        return once(fn (): ?Business => $this->user()->businesses()
            ->wherePivot('role', BusinessRole::Owner)
            ->where('businesses.type', BusinessType::Business)
            ->where('businesses.ulid', $this->string('business')->value())
            ->first());
    }
}
