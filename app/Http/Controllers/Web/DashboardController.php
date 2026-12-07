<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Send the user to their most recently joined business, or show the
     * setup checklist if they do not belong to one yet.
     */
    public function __invoke(Request $request): View|RedirectResponse
    {
        $latestBusiness = $request->user()
            ->businesses()
            ->orderByDesc('business_user.created_at')
            ->orderByDesc('business_user.id')
            ->first();

        if ($latestBusiness) {
            return redirect()->route('businesses.overview', $latestBusiness);
        }

        return view('dashboard');
    }
}
