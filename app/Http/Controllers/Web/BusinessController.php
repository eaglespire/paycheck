<?php

namespace App\Http\Controllers\Web;

use App\Enums\BusinessType;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\PracticeLinkRequest;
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
     *
     * "?link_request=1" comes from an accounting firm's request page: after
     * creating the business, the owner goes back there to accept.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Business::class);

        $chosenType = $request->enum('type', BusinessType::class);

        return view('businesses.create', [
            'businessTypes' => BusinessType::cases(),
            'chosenType' => $chosenType,
            'selectedType' => $chosenType ?? BusinessType::Business,
            'returnToLinkRequest' => $request->boolean('link_request') ? $this->linkRequestUrl($request) : null,
        ]);
    }

    /**
     * The open link request this user was looking at, if any.
     */
    private function linkRequestUrl(Request $request): ?string
    {
        $token = $request->session()->get('link_request_token');
        $linkRequest = is_string($token) ? PracticeLinkRequest::findByToken($token) : null;

        return $linkRequest !== null && $linkRequest->isOpen() && $linkRequest->isFor($request->user())
            ? route('link-requests.show', $token)
            : null;
    }
}
