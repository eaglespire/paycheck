<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AcceptLinkRequestRequest;
use App\Http\Requests\Api\V1\DeclineLinkRequestRequest;
use App\Http\Resources\V1\BusinessResource;
use App\Models\Business;
use App\Models\PracticeLinkRequest;
use App\Services\Practices\AcceptLinkRequest;
use App\Services\Practices\DeclineLinkRequest;
use Illuminate\Http\Response;

/**
 * A business owner answering an accounting firm's emailed link request.
 */
class LinkRequestResponseController extends Controller
{
    /**
     * Make the firm the accountant for the chosen business, and return it.
     */
    public function accept(AcceptLinkRequestRequest $request, AcceptLinkRequest $acceptLinkRequest): BusinessResource
    {
        /** @var PracticeLinkRequest $linkRequest Checked by the request's validation. */
        $linkRequest = $request->linkRequest();
        /** @var Business $business Checked by the request's validation. */
        $business = $request->business();

        $acceptLinkRequest->handle($linkRequest, $request->user(), $business);

        return new BusinessResource($business->load('practice'));
    }

    /**
     * Turn the request down. Nothing is linked.
     */
    public function decline(DeclineLinkRequestRequest $request, DeclineLinkRequest $declineLinkRequest): Response
    {
        /** @var PracticeLinkRequest $linkRequest Checked by the request's validation. */
        $linkRequest = $request->linkRequest();

        $declineLinkRequest->handle($linkRequest, $request->user());

        return response()->noContent();
    }
}
