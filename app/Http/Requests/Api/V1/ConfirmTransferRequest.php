<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Business;
use App\Models\Transaction;
use App\Services\Transfers\TransferCandidates;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * Confirming that a row and another (transaction: its id) are the two halves
 * of money moved between the business's own accounts.
 */
class ConfirmTransferRequest extends FormRequest
{
    /**
     * Only the owner and the accountant can pair rows.
     */
    public function authorize(): Response
    {
        return Gate::inspect('manageStatements', $this->business());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'transaction' => ['required', 'string'],
        ];
    }

    /**
     * Check the other row could really be the other half: the same amount,
     * the other way, in another of the business's accounts, a few working
     * days apart at most, and neither already paired or filed by a person.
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

                if ($this->transaction()->matched_transaction_id !== null) {
                    $validator->errors()->add('transaction', __('This row is already paired with another.'));
                } elseif ($this->otherTransaction() === null) {
                    $validator->errors()->add('transaction', __('These two rows can’t be money moved between your own accounts. Check the amounts, dates and accounts.'));
                }
            },
        ];
    }

    /**
     * Get the other half, if it could be one.
     */
    public function otherTransaction(): ?Transaction
    {
        return once(function (): ?Transaction {
            $candidates = TransferCandidates::around($this->business(), [$this->transaction()])->for($this->transaction());

            foreach ($candidates as $candidate) {
                if ($candidate['transaction']->ulid === $this->string('transaction')->value()) {
                    return $candidate['transaction'];
                }
            }

            return null;
        });
    }

    /**
     * Get the business from the route.
     */
    public function business(): Business
    {
        /** @var Business */
        return $this->route('business');
    }

    /**
     * Get the row from the route.
     */
    public function transaction(): Transaction
    {
        /** @var Transaction */
        return $this->route('transaction');
    }
}
