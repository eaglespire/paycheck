<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BusinessRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RemoveMemberRequest;
use App\Http\Requests\Api\V1\UpdateMemberRequest;
use App\Http\Resources\V1\MemberResource;
use App\Models\Business;
use App\Models\User;
use App\Services\Businesses\ChangeMemberRole;
use App\Services\Businesses\RemoveMember;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * The people in a business. Routes are scoped, so {user} is always a member.
 */
class MemberController extends Controller
{
    /**
     * List the members of the business. Any member can see the team.
     */
    public function index(Business $business): AnonymousResourceCollection
    {
        return MemberResource::collection($business->members()->get());
    }

    /**
     * Change a member's role. Owner only.
     */
    public function update(UpdateMemberRequest $request, Business $business, User $user, ChangeMemberRole $changeMemberRole): MemberResource
    {
        $changeMemberRole->handle($business, $user, BusinessRole::from($request->string('role')->value()));

        return new MemberResource($business->users()->whereKey($user->getKey())->sole());
    }

    /**
     * Remove a member. The owner can remove anyone else; members can leave by
     * confirming their password.
     */
    public function destroy(RemoveMemberRequest $request, Business $business, User $user, RemoveMember $removeMember): Response
    {
        $removeMember->handle($business, $user);

        return response()->noContent();
    }
}
