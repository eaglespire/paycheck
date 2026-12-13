<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Business;
use App\Models\Category;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Renaming a category, or archiving it or bringing it back. Its kind can't
 * change, because the rows in it were filed as that kind.
 */
class UpdateCategoryRequest extends FormRequest
{
    /**
     * Only the owner and the accountant can change categories.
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
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('categories')->where('business_id', $this->business()->id)->ignore($this->category()->id)],
            'archived' => ['sometimes', 'boolean'],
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

    /**
     * Get the category from the route.
     */
    public function category(): Category
    {
        /** @var Category */
        return $this->route('category');
    }
}
