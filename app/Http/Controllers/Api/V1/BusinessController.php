<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreBusinessRequest;
use App\Http\Resources\V1\BusinessResource;
use App\Models\Business;
use App\Services\Businesses\CreateBusiness;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class BusinessController extends Controller
{
    /**
     * List the businesses the signed-in user belongs to.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $businesses = $request->user()
            ->businesses()
            ->orderBy('name')
            ->orderBy('businesses.id')
            ->get();

        return BusinessResource::collection($businesses);
    }

    /**
     * Create a business owned by the signed-in user.
     */
    public function store(StoreBusinessRequest $request, CreateBusiness $createBusiness): JsonResponse
    {
        /** @var array{type: string, name: string, rc_number?: string|null, tin?: string|null, is_professional_services: bool, financial_year_start_month: int} $attributes */
        $attributes = $request->validated();

        $business = $createBusiness->handle($request->user(), $attributes);

        return $this->showForUser($request, $business)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show a business the signed-in user belongs to.
     */
    public function show(Request $request, Business $business): BusinessResource
    {
        Gate::authorize('view', $business);

        return $this->showForUser($request, $business);
    }

    /**
     * Load the business through the user's memberships so the role is included.
     */
    private function showForUser(Request $request, Business $business): BusinessResource
    {
        return new BusinessResource(
            $request->user()->businesses()->whereKey($business->getKey())->sole()
        );
    }
}
