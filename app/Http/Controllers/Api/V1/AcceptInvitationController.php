<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AcceptInvitationRequest;
use App\Http\Resources\V1\BusinessResource;
use App\Models\BusinessInvitation;
use App\Services\Businesses\AcceptInvitation;

class AcceptInvitationController extends Controller
{
    /**
     * Join the business an invitation is for, and return it with the new role.
     */
    public function __invoke(AcceptInvitationRequest $request, AcceptInvitation $acceptInvitation): BusinessResource
    {
        /** @var BusinessInvitation $invitation Checked by the request's validation. */
        $invitation = $request->invitation();

        $business = $acceptInvitation->handle($invitation, $request->user());

        return new BusinessResource(
            $request->user()->businesses()->whereKey($business->getKey())->sole()
        );
    }
}
