<?php

namespace App\Http\Controllers\Web;

use App\Enums\BusinessType;
use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class BusinessController extends Controller
{
    /**
     * Show the "add your business" form. The form submits to the API.
     */
    public function create(): View
    {
        Gate::authorize('create', Business::class);

        return view('businesses.create', [
            'businessTypes' => BusinessType::cases(),
        ]);
    }
}
