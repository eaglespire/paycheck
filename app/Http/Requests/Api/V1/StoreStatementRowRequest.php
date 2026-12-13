<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\TransactionDirection;
use App\Exceptions\StatementUnreadable;
use App\Models\Business;
use App\Services\Statements\StatementReading;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Enum;

/**
 * A row the AI missed, added to a statement by hand. Amounts are naira as
 * people type them, like "12,500" or "12500.50".
 */
class StoreStatementRowRequest extends FormRequest
{
    /**
     * Only the owner and the accountant can change a statement's rows.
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
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:tomorrow'],
            'narration' => ['required', 'string', 'max:1000'],
            'reference' => ['nullable', 'string', 'max:255'],
            'direction' => ['required', new Enum(TransactionDirection::class)],
            'amount' => ['required', 'string', 'max:30', $this->naira(positive: true)],
            'balance' => ['nullable', 'string', 'max:30', $this->naira(positive: false)],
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
            'date.required' => __('Enter the date.'),
            'date.date_format' => __('Enter the date as it appears on the statement.'),
            'date.after_or_equal' => __('Enter a date from 2000 onwards.'),
            'date.before_or_equal' => __('The date can’t be in the future.'),
            'narration.required' => __('Enter the description.'),
            'direction.required' => __('Choose money in or money out.'),
            'amount.required' => __('Enter the amount.'),
        ];
    }

    /**
     * Get the new row's details in the form AddStatementRow takes.
     *
     * @return array{date: string, narration: string, reference: string|null, direction: TransactionDirection, amount_kobo: int, balance_after_kobo: int|null}
     */
    public function newRow(): array
    {
        return [
            'date' => $this->string('date')->value(),
            'narration' => $this->string('narration')->squish()->value(),
            'reference' => $this->filled('reference') ? $this->string('reference')->trim()->value() : null,
            'direction' => TransactionDirection::from($this->string('direction')->value()),
            'amount_kobo' => (int) self::kobo($this->input('amount')),
            'balance_after_kobo' => $this->filled('balance') ? self::kobo($this->input('balance')) : null,
        ];
    }

    /**
     * Get the details in the form the services take, only for the fields sent.
     *
     * @return array{date?: string, narration?: string, reference?: string|null, direction?: TransactionDirection, amount_kobo?: int, balance_after_kobo?: int|null}
     */
    public function details(): array
    {
        $details = [];

        if ($this->has('date')) {
            $details['date'] = $this->string('date')->value();
        }

        if ($this->has('narration')) {
            $details['narration'] = $this->string('narration')->squish()->value();
        }

        if ($this->has('reference')) {
            $details['reference'] = $this->filled('reference') ? $this->string('reference')->trim()->value() : null;
        }

        if ($this->has('direction')) {
            $details['direction'] = TransactionDirection::from($this->string('direction')->value());
        }

        if ($this->has('amount')) {
            $details['amount_kobo'] = (int) self::kobo($this->input('amount'));
        }

        if ($this->has('balance')) {
            $details['balance_after_kobo'] = $this->filled('balance') ? self::kobo($this->input('balance')) : null;
        }

        return $details;
    }

    /**
     * Check a naira amount can be read, and is above zero if it must be.
     */
    private function naira(bool $positive): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($positive): void {
            $kobo = self::kobo($value);

            if ($kobo === null) {
                $fail(__('Enter an amount like 12,500.00.'));
            } elseif ($positive && $kobo <= 0) {
                $fail(__('Enter an amount above zero.'));
            }
        };
    }

    /**
     * Read a naira amount as kobo, or null if it isn't one.
     */
    private static function kobo(mixed $naira): ?int
    {
        try {
            return StatementReading::kobo($naira);
        } catch (StatementUnreadable) {
            return null;
        }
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
