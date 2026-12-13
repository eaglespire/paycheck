<?php

namespace App\Http\Controllers\Web;

use App\Enums\CategoryKind;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class CategoryController extends Controller
{
    /**
     * Show a business's categories, grouped by kind, and the rules that file
     * rows for it. Only the owner and the accountant can see them.
     */
    public function __invoke(Business $business): View
    {
        Gate::authorize('manageCategories', $business);

        $categories = $business->categories()->withCount('transactions')->orderBy('name')->get();

        return view('businesses.categories', [
            'business' => $business,
            'groups' => collect(CategoryKind::cases())->mapWithKeys(fn (CategoryKind $kind): array => [
                $kind->value => $categories->filter(fn (Category $category): bool => $category->kind === $kind)->values(),
            ]),
            'archivedCount' => $categories->whereNotNull('archived_at')->count(),
            'rules' => $business->categoryRules()->with(['category', 'creator'])->latest('id')->get(),
            'canEdit' => $business->hasActiveSubscription(),
        ]);
    }
}
