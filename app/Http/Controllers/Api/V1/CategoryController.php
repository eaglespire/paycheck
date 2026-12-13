<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CategoryKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCategoryRequest;
use App\Http\Requests\Api\V1\UpdateCategoryRequest;
use App\Http\Resources\V1\CategoryResource;
use App\Models\Business;
use App\Models\Category;
use App\Services\Categories\AddCategory;
use App\Services\Categories\DeleteCategory;
use App\Services\Categories\UpdateCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * A business's categories. Routes are scoped, so {category} always belongs to {business}.
 */
class CategoryController extends Controller
{
    /**
     * List the categories, archived ones included, with how many rows each holds.
     */
    public function index(Business $business): AnonymousResourceCollection
    {
        Gate::authorize('manageCategories', $business);

        return CategoryResource::collection(
            $business->categories()->withCount('transactions')->orderBy('name')->get()
        );
    }

    /**
     * Add a category.
     */
    public function store(StoreCategoryRequest $request, Business $business, AddCategory $addCategory): JsonResponse
    {
        $category = $addCategory->handle(
            $business,
            $request->string('name')->squish()->value(),
            CategoryKind::from($request->string('kind')->value()),
            $request->user(),
        );

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    /**
     * Rename a category, or archive it ("archived": true) or bring it back.
     */
    public function update(UpdateCategoryRequest $request, Business $business, Category $category, UpdateCategory $updateCategory): CategoryResource
    {
        return new CategoryResource($updateCategory->handle(
            $category,
            $request->has('name') ? $request->string('name')->squish()->value() : null,
            $request->has('archived') ? $request->boolean('archived') : null,
            $request->user(),
        ));
    }

    /**
     * Delete a category no row uses. One that's in use must be archived instead.
     */
    public function destroy(Request $request, Business $business, Category $category, DeleteCategory $deleteCategory): Response
    {
        Gate::authorize('manageCategories', $business);

        $rows = $category->transactions()->count();
        abort_if($rows > 0, 409, trans_choice(
            ':count row is in this category. Archive it instead, so the row keeps its category.|:count rows are in this category. Archive it instead, so those rows keep their category.',
            $rows,
        ));

        $deleteCategory->handle($category, $request->user());

        return response()->noContent();
    }
}
