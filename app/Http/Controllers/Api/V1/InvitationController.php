<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BusinessRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreInvitationRequest;
use App\Http\Resources\V1\InvitationResource;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Services\Businesses\CancelInvitation;
use App\Services\Businesses\InviteMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Pending invitations to join a business. Owner only.
 */
class InvitationController extends Controller
{
    /**
     * List the pending invitations, newest first.
     */
    public function index(Business $business): AnonymousResourceCollection
    {
        Gate::authorize('manageMembers', $business);

        return InvitationResource::collection(
            $business->invitations()->latest()->latest('id')->get()
        );
    }

    /**
     * Invite someone by email. Inviting an address again replaces its invitation.
     */
    public function store(StoreInvitationRequest $request, Business $business, InviteMember $inviteMember): JsonResponse
    {
        $invitation = $inviteMember->handle(
            $business,
            $request->user(),
            $request->string('email')->value(),
            BusinessRole::from($request->string('role')->value()),
        );

        return (new InvitationResource($invitation))->response()->setStatusCode(201);
    }

    /**
     * Send the invitation again with a fresh link and expiry date.
     */
    public function resend(Request $request, Business $business, BusinessInvitation $invitation, InviteMember $inviteMember): InvitationResource
    {
        Gate::authorize('manageMembers', $business);

        return new InvitationResource(
            $inviteMember->handle($business, $request->user(), $invitation->email, $invitation->role)
        );
    }

    /**
     * Cancel an invitation so its link stops working.
     */
    public function destroy(Business $business, BusinessInvitation $invitation, CancelInvitation $cancelInvitation): Response
    {
        Gate::authorize('manageMembers', $business);

        $cancelInvitation->handle($invitation);

        return response()->noContent();
    }
}
