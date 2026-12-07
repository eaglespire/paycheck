<?php

namespace App\Http\Controllers\Web;

use App\Enums\BusinessRole;
use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    /**
     * Show the people in a business. Every member can see the team; only the
     * owner sees pending invitations and the controls to change things.
     */
    public function __invoke(Request $request, Business $business): View
    {
        $canManageMembers = $request->user()->can('manageMembers', $business);

        return view('businesses.team', [
            'business' => $business,
            'role' => $request->user()->roleIn($business),
            'canManageMembers' => $canManageMembers,
            'members' => $business->members()->get(),
            'invitations' => $canManageMembers
                ? $business->invitations()->latest()->latest('id')->get()
                : collect(),
            'assignableRoles' => BusinessRole::assignable(),
        ]);
    }
}
