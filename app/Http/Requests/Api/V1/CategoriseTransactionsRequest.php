<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Business;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * Filing several rows under one category at once.
 */
class CategoriseTransactionsRequest extends FormRequest
{
    /** Most rows that can be categorised in one go. */
    public const int MaxRows = 500;

    /**
     * Only the owner and the accountant can categorise rows.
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
            'transactions' => ['required', 'array', 'min:1', 'max:'.self::MaxRows],
            'transactions.*' => ['required', 'string', 'distinct'],
            'category' => ['required', 'string'],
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
            'transactions.required' => __('Tick the rows to categorise.'),
            'transactions.max' => __('Categorise up to :max rows at a time.'),
            'category.required' => __('Choose a category.'),
        ];
    }

    /**
     * Check every row is the business's own and fits the category.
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

                $category = $this->category();

                if ($category === null) {
                    $validator->errors()->add('category', __('Choose one of this business’s categories.'));

                    return;
                }

                if ($this->transactions()->count() !== count($this->array('transactions'))) {
                    $validator->errors()->add('transactions', __('Some of these rows no longer exist. Reload the page and try again.'));

                    return;
                }

                if ($this->transactions()->contains(fn (Transaction $transaction): bool => ! $category->fits($transaction->direction))) {
                    $validator->errors()->add('category', $category->fitMessage());
                }
            },
        ];
    }

    /**
     * Get the chosen category.
     */
    public function category(): ?Category
    {
        return once(fn (): ?Category => $this->business()->categories()->active()->where('ulid', $this->string('category')->value())->first());
    }

    /**
     * Get the chosen rows.
     *
     * @return Collection<int, Transaction>
     */
    public function transactions(): Collection
    {
        return once(fn (): Collection => $this->business()->transactions()->whereIn('ulid', $this->array('transactions'))->get());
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
