<?php

namespace App\Http\Controllers\Web;

use App\Enums\BusinessType;
use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BusinessController extends Controller
{
    /**
     * Show the "add your business" form. The form submits to the API.
     *
     * "?type=practice" pre-selects the account type chosen on the dashboard.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Business::class);

        return view('businesses.create', [
            'businessTypes' => BusinessType::cases(),
            'selectedType' => $request->enum('type', BusinessType::class) ?? BusinessType::Business,
        ]);
    }
}
