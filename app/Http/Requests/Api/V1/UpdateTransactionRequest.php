<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Correcting a row the AI misread. Send only the details that change; each
 * follows the same rules as adding a row.
 */
class UpdateTransactionRequest extends StoreStatementRowRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [];

        foreach (parent::rules() as $field => $fieldRules) {
            $rules[$field] = ['sometimes', ...(is_array($fieldRules) ? $fieldRules : [$fieldRules])];
        }

        return $rules;
    }
}
