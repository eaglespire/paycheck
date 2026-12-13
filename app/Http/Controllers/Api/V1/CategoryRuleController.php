<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCategoryRuleRequest;
use App\Http\Resources\V1\CategoryRuleResource;
use App\Models\Business;
use App\Models\Category;
use App\Models\CategoryRule;
use App\Services\Categories\DeleteCategoryRule;
use App\Services\Categories\RememberCategoryRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * A business's remembered rules for categorising rows. Routes are scoped,
 * so {categoryRule} always belongs to {business}.
 */
class CategoryRuleController extends Controller
{
    /**
     * List the rules, newest first.
     */
    public function index(Business $business): AnonymousResourceCollection
    {
        Gate::authorize('manageCategories', $business);

        return CategoryRuleResource::collection(
            $business->categoryRules()->with('category')->latest()->latest('id')->get()
        );
    }

    /**
     * Remember a rule and file the matching rows under it now. Rows a person
     * categorised are left alone. meta.applied says how many rows it filed.
     * Saving the same phrase again points it at the new category.
     */
    public function store(StoreCategoryRuleRequest $request, Business $business, RememberCategoryRule $rememberCategoryRule): JsonResponse
    {
        /** @var Category $category */
        $category = $request->category();

        [$rule, $applied] = $rememberCategoryRule->handle(
            $business,
            $category,
            $request->direction(),
            $request->string('phrase')->value(),
            $request->user(),
        );

        return (new CategoryRuleResource($rule->load('category')))
            ->additional(['meta' => ['applied' => $applied]])
            ->response()
            ->setStatusCode($rule->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Forget a rule. Rows it filed keep their category.
     */
    public function destroy(Request $request, Business $business, CategoryRule $categoryRule, DeleteCategoryRule $deleteCategoryRule): Response
    {
        Gate::authorize('manageCategories', $business);

        $deleteCategoryRule->handle($categoryRule, $request->user());

        return response()->noContent();
    }
}
