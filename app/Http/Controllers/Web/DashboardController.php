<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * Show the signed-in user's dashboard.
     */
    public function __invoke(): View
    {
        return view('dashboard');
    }
}
