<?php

namespace App\Http\Controllers\Web;

use App\Enums\BusinessRole;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\Money\SummariseMoney;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BusinessOverviewController extends Controller
{
    /**
     * Show a business's overview page. Membership is checked by the route's
     * "can:view,business" middleware, which returns 404 to outsiders. The
     * turnover card is for the owner and the accountant only.
     */
    public function __invoke(Request $request, Business $business, SummariseMoney $summariseMoney): View
    {
        $user = $request->user();
        $role = $user->roleIn($business);
        $isOwner = $role === BusinessRole::Owner;
        $members = $business->members()->get();
        $pendingInvitationCount = $isOwner ? $business->invitations()->count() : 0;
        $now = CarbonImmutable::now(config()->string('app.display_timezone'));

        return view('businesses.overview', [
            'business' => $business,
            'role' => $role,
            'isOwner' => $isOwner,
            'greeting' => $this->greeting($now, $user->firstName()),
            'today' => $now,
            'members' => $members,
            'pendingInvitationCount' => $pendingInvitationCount,
            'hasInvitedTeam' => $members->count() > 1 || $pendingInvitationCount > 0,
            'hasBankAccount' => $isOwner && $business->bankAccounts()->exists(),
            'financialYear' => $business->financialYear($now),
            // Turnover comes from bank statements, which staff can't see.
            'money' => $user->can('manageStatements', $business) ? $summariseMoney->handle($business) : null,
        ]);
    }

    /**
     * Greet the user for the time of day in Lagos.
     */
    private function greeting(CarbonImmutable $now, string $firstName): string
    {
        return match (true) {
            $now->hour < 12 => __('Good morning, :name', ['name' => $firstName]),
            $now->hour < 17 => __('Good afternoon, :name', ['name' => $firstName]),
            default => __('Good evening, :name', ['name' => $firstName]),
        };
    }
}
