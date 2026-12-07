<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BusinessOverviewController extends Controller
{
    /**
     * Show a business's overview page. Membership is checked by the route's
     * "can:view,business" middleware, which returns 404 to outsiders.
     */
    public function __invoke(Request $request, Business $business): View
    {
        return view('businesses.overview', [
            'business' => $business,
            'role' => $request->user()->roleIn($business),
        ]);
    }
}
