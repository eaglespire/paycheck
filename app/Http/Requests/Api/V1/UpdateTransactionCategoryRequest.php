<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Business;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * Filing one row under a category, or taking it out of one (category: null).
 */
class UpdateTransactionCategoryRequest extends FormRequest
{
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
            'category' => ['present', 'nullable', 'string'],
        ];
    }

    /**
     * Check the category is the business's own, still in use, and fits the row.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->input('category') === null) {
                    return;
                }

                $category = $this->category();

                if ($category === null) {
                    $validator->errors()->add('category', __('Choose one of this business’s categories.'));
                } elseif (! $category->fits($this->transaction()->direction)) {
                    $validator->errors()->add('category', $category->fitMessage());
                }
            },
        ];
    }

    /**
     * Get the chosen category, or null to take the row out of its category.
     */
    public function category(): ?Category
    {
        return once(fn (): ?Category => $this->filled('category')
            ? $this->business()->categories()->active()->where('ulid', $this->string('category')->value())->first()
            : null);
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
