<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\PracticeLinkRequest;
use App\Models\User;
use App\Services\Businesses\AcceptInvitation;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = '/dashboard';

    /**
     * The business joined by accepting an invitation during sign-up, if any.
     */
    private ?Business $joinedBusiness = null;

    /**
     * Create a new controller instance.
     */
    public function __construct(private AcceptInvitation $acceptInvitation)
    {
        $this->middleware('guest');
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @param  array<string, mixed>  $data
     */
    protected function validator(array $data): ValidatorContract
    {
        return Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);
    }

    /**
     * Take someone who joined through an invitation straight to the business.
     * Everyone else goes back to the page they came from, or the dashboard.
     */
    protected function registered(Request $request, mixed $user): RedirectResponse
    {
        if ($this->joinedBusiness !== null) {
            $request->session()->forget('url.intended');

            return redirect()
                ->route('businesses.overview', $this->joinedBusiness)
                ->with('toast', __('Welcome to :business.', ['business' => $this->joinedBusiness->name]));
        }

        return redirect()->intended($this->redirectPath());
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @param  array{name: string, email: string, password: string}  $data
     */
    protected function create(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $this->joinedBusiness = $this->acceptInvitationFromSession($user);
        $this->verifyEmailFromLinkRequest($user);

        return $user;
    }

    /**
     * Someone who opened an accounting firm's request before signing up with
     * the address it was sent to has proved they own that address, so they
     * can go straight on to create their business and accept. The session
     * keeps the token, so creating the business brings them back to the request.
     */
    private function verifyEmailFromLinkRequest(User $user): void
    {
        $token = request()->session()->get('link_request_token');
        $linkRequest = is_string($token) ? PracticeLinkRequest::findByToken($token) : null;

        if ($linkRequest !== null && $linkRequest->isOpen() && $linkRequest->isFor($user) && ! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }
    }

    /**
     * Accept the invitation the guest opened before signing up, if it was sent
     * to the address they signed up with.
     *
     * The invitation link already proved they own that address, so accepting
     * marks the email verified. That happens before the Registered event, so
     * no separate verification email is sent.
     */
    private function acceptInvitationFromSession(User $user): ?Business
    {
        $token = request()->session()->pull('invitation_token');
        $invitation = is_string($token) ? BusinessInvitation::findByToken($token) : null;

        if ($invitation === null || $invitation->isExpired() || ! $invitation->isFor($user)) {
            return null;
        }

        return $this->acceptInvitation->handle($invitation, $user);
    }
}
