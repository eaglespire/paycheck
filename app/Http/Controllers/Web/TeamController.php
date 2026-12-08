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
     * When an accounting practice keeps the books, its people are shown too.
     */
    public function __invoke(Request $request, Business $business): View
    {
        $canManageMembers = $request->user()->can('manageMembers', $business);
        $practice = $business->practice;

        return view('businesses.team', [
            'business' => $business,
            'role' => $request->user()->roleIn($business),
            'canManageMembers' => $canManageMembers,
            'members' => $business->members()->get(),
            'invitations' => $canManageMembers
                ? $business->invitations()->latest()->latest('id')->get()
                : collect(),
            'assignableRoles' => BusinessRole::assignable(),
            'practice' => $practice,
            'practiceMembers' => $practice?->members()->get() ?? collect(),
            'canRemovePractice' => $practice !== null && $request->user()->can('removePractice', $business),
        ]);
    }
}
