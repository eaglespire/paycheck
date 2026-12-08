<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RemoveClientRequest;
use App\Http\Requests\Api\V1\StoreClientRequest;
use App\Http\Resources\V1\ClientResource;
use App\Models\Business;
use App\Services\Practices\AddClient;
use App\Services\Practices\UnlinkPractice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * An accounting practice's client businesses. Routes are scoped, so {client}
 * is always a client of {business}, the practice.
 */
class ClientController extends Controller
{
    /**
     * List the practice's clients by name. Anyone in the practice can see them.
     */
    public function index(Business $business): AnonymousResourceCollection
    {
        Gate::authorize('viewClients', $business);

        return ClientResource::collection(Business::forClientList($business));
    }

    /**
     * Add a client business that isn't on Paycheck yet.
     */
    public function store(StoreClientRequest $request, Business $business, AddClient $addClient): JsonResponse
    {
        /** @var array{name: string, rc_number?: string|null, tin?: string|null, is_professional_services: bool, financial_year_start_month: int} $attributes */
        $attributes = $request->validated();

        $client = $addClient->handle($business, $request->user(), $attributes);

        return (new ClientResource($client->load('subscription')))->response()->setStatusCode(201);
    }

    /**
     * Stop managing a client. Needs the practice owner's password.
     */
    public function destroy(RemoveClientRequest $request, Business $business, Business $client, UnlinkPractice $unlinkPractice): Response
    {
        $unlinkPractice->handle($client, $request->user());

        return response()->noContent();
    }
}
