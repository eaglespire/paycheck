<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\CategoryKind;
use App\Models\Business;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * A new category of the business's own.
 */
class StoreCategoryRequest extends FormRequest
{
    /**
     * Only the owner and the accountant can add categories.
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
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->where('business_id', $this->business()->id)],
            'kind' => ['required', new Enum(CategoryKind::class)],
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
            'name.required' => __('Enter a name for the category.'),
            'name.unique' => __('There’s already a category with this name.'),
            'kind.required' => __('Choose what kind of category it is.'),
        ];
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
