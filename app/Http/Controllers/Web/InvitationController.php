<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BusinessInvitation;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InvitationController extends Controller
{
    /**
     * Show the page an invitation email links to.
     *
     * Guests can open it too. Their next sign-in or sign-up brings them back
     * here to accept.
     */
    public function show(Request $request, string $token): Response
    {
        $invitation = BusinessInvitation::findByToken($token);

        if ($invitation === null || $invitation->isExpired()) {
            return response()->view('invitations.invalid', ['isExpired' => $invitation !== null], $invitation ? 410 : 404);
        }

        $user = $request->user();

        if ($user === null) {
            // Log in: come back here. Sign up with the invited address: join straight away.
            redirect()->setIntendedUrl($request->fullUrl());
            $request->session()->put('invitation_token', $token);
        }

        return response()->view('invitations.show', [
            'invitation' => $invitation->load('business', 'inviter'),
            'token' => $token,
            'user' => $user,
            'isForUser' => $user !== null && $invitation->isFor($user),
            'isAlreadyMember' => $user?->roleIn($invitation->business) !== null,
        ]);
    }
}
