<?php

namespace App\Http\Controllers\Web;

use App\Enums\BusinessRole;
use App\Enums\BusinessType;
use App\Http\Controllers\Controller;
use App\Models\PracticeLinkRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class LinkRequestController extends Controller
{
    /**
     * Show the page an accounting firm's request email links to.
     *
     * Guests can open it too: their next sign-in or sign-up brings them back
     * here. The token is kept in the session so that someone who has to
     * create their business first is brought back here afterwards.
     */
    public function show(Request $request, string $token): Response
    {
        $linkRequest = PracticeLinkRequest::findByToken($token);

        if ($linkRequest === null || ! $linkRequest->isOpen()) {
            return response()->view('link-requests.invalid', ['isExpired' => $linkRequest?->isExpired() ?? false], $linkRequest ? 410 : 404);
        }

        $request->session()->put('link_request_token', $token);

        $user = $request->user();

        if ($user === null) {
            redirect()->setIntendedUrl($request->fullUrl());
        }

        $isForUser = $user !== null && $linkRequest->isFor($user);

        return response()->view('link-requests.show', [
            'linkRequest' => $linkRequest->load('practice', 'requester'),
            'token' => $token,
            'user' => $user,
            'isForUser' => $isForUser,
            'ownedBusinesses' => $isForUser
                ? $user->businesses()
                    ->wherePivot('role', BusinessRole::Owner)
                    ->where('businesses.type', BusinessType::Business)
                    ->with('practice')
                    ->orderBy('name')
                    ->orderBy('businesses.id')
                    ->get()
                : collect(),
        ]);
    }
}
