<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\TransactionDirection;
use App\Models\Business;
use App\Models\Category;
use App\Services\Categories\DescriptionMatcher;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

/**
 * A rule to remember: money in or out whose description contains a phrase
 * goes into a category.
 */
class StoreCategoryRuleRequest extends FormRequest
{
    /**
     * Only the owner and the accountant can make rules.
     */
    public function authorize(): Response
    {
        return Gate::inspect('manageCategories', $this->business());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string'],
            'direction' => ['required', new Enum(TransactionDirection::class)],
            'phrase' => ['required', 'string', 'max:100'],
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
            'category.required' => __('Choose a category.'),
            'phrase.required' => __('Enter words from the description.'),
            'phrase.max' => __('Keep the words under 100 characters.'),
        ];
    }

    /**
     * Check the phrase has words in it and the category fits.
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

                if (mb_strlen(DescriptionMatcher::normalise($this->string('phrase')->value())) < 2) {
                    $validator->errors()->add('phrase', __('Enter words from the description.'));
                }

                $category = $this->category();

                if ($category === null) {
                    $validator->errors()->add('category', __('Choose one of this business’s categories.'));
                } elseif (! $category->fits($this->direction())) {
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
     * Get which way the money moves.
     */
    public function direction(): TransactionDirection
    {
        return TransactionDirection::from($this->string('direction')->value());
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
