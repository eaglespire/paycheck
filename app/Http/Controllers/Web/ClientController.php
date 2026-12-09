<?php

namespace App\Http\Controllers\Web;

use App\Enums\LinkRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ClientController extends Controller
{
    /**
     * Show an accounting practice's client businesses. Anyone in the practice
     * can see them; only the owner sees the controls to add and remove.
     */
    public function __invoke(Request $request, Business $business): View
    {
        Gate::authorize('viewClients', $business);

        return view('businesses.clients', [
            'business' => $business,
            'clients' => Business::forClientList($business),
            'canManageClients' => $request->user()->can('manageClients', $business),
            'openAddOnLoad' => $request->boolean('add'),
            'openTab' => $request->query('tab') === 'requests' ? 'requests' : 'clients',
            'linkRequests' => $business->linkRequests()
                ->where('status', '!=', LinkRequestStatus::Accepted)
                ->with('requester')
                ->latest('updated_at')
                ->latest('id')
                ->get(),
        ]);
    }
}
