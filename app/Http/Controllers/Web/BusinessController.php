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
     * "?type=…" carries the choice made on the welcome dashboard. With it, the
     * form is tailored to that type and doesn't ask again; without it (from
     * "Add a business"), the form shows the type picker.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Business::class);

        $chosenType = $request->enum('type', BusinessType::class);

        return view('businesses.create', [
            'businessTypes' => BusinessType::cases(),
            'chosenType' => $chosenType,
            'selectedType' => $chosenType ?? BusinessType::Business,
        ]);
    }
}
