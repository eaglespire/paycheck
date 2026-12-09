<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\LinkRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreLinkRequestRequest;
use App\Http\Resources\V1\LinkRequestResource;
use App\Models\Business;
use App\Models\PracticeLinkRequest;
use App\Services\Practices\CancelLinkRequest;
use App\Services\Practices\RequestPracticeLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * An accounting firm's requests to link businesses that are already on
 * Paycheck. Everyone in the firm can see them; only the owner can send,
 * resend or cancel.
 */
class LinkRequestController extends Controller
{
    /**
     * List the requests that haven't been accepted, newest first.
     */
    public function index(Business $business): AnonymousResourceCollection
    {
        Gate::authorize('viewClients', $business);

        return LinkRequestResource::collection(
            $business->linkRequests()
                ->where('status', '!=', LinkRequestStatus::Accepted)
                ->with('requester')
                ->latest('updated_at')
                ->latest('id')
                ->get()
        );
    }

    /**
     * Email a request to a business owner. The response is the same whether
     * or not the address has an account.
     */
    public function store(StoreLinkRequestRequest $request, Business $business, RequestPracticeLink $requestPracticeLink): JsonResponse
    {
        $linkRequest = $requestPracticeLink->handle($business, $request->user(), $request->string('email')->value());

        return (new LinkRequestResource($linkRequest->load('requester')))->response()->setStatusCode(201);
    }

    /**
     * Send the request again with a fresh link and expiry date.
     */
    public function resend(Request $request, Business $business, PracticeLinkRequest $linkRequest, RequestPracticeLink $requestPracticeLink): LinkRequestResource
    {
        Gate::authorize('manageClients', $business);

        return new LinkRequestResource(
            $requestPracticeLink->handle($business, $request->user(), $linkRequest->email)->load('requester')
        );
    }

    /**
     * Cancel a request so its link stops working.
     */
    public function destroy(Request $request, Business $business, PracticeLinkRequest $linkRequest, CancelLinkRequest $cancelLinkRequest): Response
    {
        Gate::authorize('manageClients', $business);

        $cancelLinkRequest->handle($linkRequest, $request->user());

        return response()->noContent();
    }
}
