<?php

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\PracticeLinkRequest;
use App\Models\User;
use App\Notifications\PracticeLinkRequested;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Js;

beforeEach(function () {
    $this->firmOwner = User::factory()->create(['name' => 'Funke Adebayo']);
    $this->firm = Business::factory()->practice()->withMember($this->firmOwner)->create(['name' => 'Adebayo & Co']);
    $this->linkRequest = PracticeLinkRequest::factory()->for($this->firm, 'practice')->for($this->firmOwner, 'requester')->withToken('the-token')
        ->create(['email' => 'bola@example.com']);
});

describe('the request page', function () {
    it('asks a guest to log in or sign up, and brings them back', function () {
        $this->get(route('link-requests.show', 'the-token'))
            ->assertOk()
            ->assertSee('Adebayo &amp; Co wants to be your accounting firm', escape: false)
            ->assertSee('Funke Adebayo at Adebayo &amp; Co would like to keep the books for your business.', escape: false)
            ->assertSee('bola@example.com')
            ->assertSee(route('register', ['email' => 'bola@example.com']), escape: false)
            ->assertSessionHas('url.intended', route('link-requests.show', 'the-token'))
            ->assertSessionHas('link_request_token', 'the-token');
    });

    it('lets the owner choose which business, showing any current firm', function () {
        $owner = User::factory()->create(['email' => 'bola@example.com']);
        $otherFirm = Business::factory()->practice()->create(['name' => 'Okafor & Partners']);
        Business::factory()->withMember($owner)->create(['name' => 'Bola Bakes']);
        Business::factory()->withMember($owner)->create(['name' => 'Bola Catering', 'practice_id' => $otherFirm->id]);
        Business::factory()->withMember($owner)->create(['name' => 'Bola Events', 'practice_id' => $this->firm->id]);
        tap(Business::factory()->create(['name' => 'Not Bola’s']), fn (Business $business) => $business->users()->attach($owner, ['role' => BusinessRole::Staff]));

        $this->actingAs($owner)
            ->get(route('link-requests.show', 'the-token'))
            ->assertOk()
            ->assertSeeInOrder(['Bola Bakes', 'No accounting firm yet', 'Bola Catering', 'Accounting firm: Okafor &amp; Partners', 'Bola Events', 'Already with Adebayo &amp; Co'], escape: false)
            ->assertDontSee('Not Bola’s')
            ->assertSee('Accept request')
            ->assertSee('Decline')
            ->assertSee(Js::from(route('api.v1.link-requests.accept'))->toHtml(), escape: false);
    });

    it('asks someone without a business to add one first', function () {
        $owner = User::factory()->create(['email' => 'bola@example.com']);

        $this->actingAs($owner)
            ->get(route('link-requests.show', 'the-token'))
            ->assertOk()
            ->assertSee('Add your business')
            ->assertSee(route('businesses.create', ['type' => 'business', 'link_request' => 1]))
            ->assertDontSee('Accept request');
    });

    it('warns someone logged in with a different address', function () {
        $this->actingAs(User::factory()->create(['email' => 'someone@example.com']))
            ->get(route('link-requests.show', 'the-token'))
            ->assertOk()
            ->assertSee('You’re logged in as someone@example.com, but this request was sent to bola@example.com.')
            ->assertDontSee('Accept request');
    });

    it('explains a link that no longer works', function (string $case, int $status, string $title) {
        match ($case) {
            'expired' => $this->linkRequest->forceFill(['expires_at' => now()->subMinute()])->save(),
            'declined' => $this->linkRequest->forceFill(['status' => 'declined'])->save(),
            'unknown' => null,
        };

        $this->get(route('link-requests.show', $case === 'unknown' ? 'nope' : 'the-token'))
            ->assertStatus($status)
            ->assertSee($title);
    })->with([
        'expired' => ['expired', 410, 'This request has expired'],
        'answered' => ['declined', 410, 'This request isn’t open any more'],
        'unknown' => ['unknown', 404, 'This request isn’t open any more'],
    ]);
});

describe('new owners', function () {
    it('verifies the email of someone who signs up from the request, and brings them back', function () {
        $this->get(route('link-requests.show', 'the-token'));

        $this->post(route('register'), [
            'name' => 'Bola Ade',
            'email' => 'bola@example.com',
            'password' => 'a-Strong-password-123',
            'password_confirmation' => 'a-Strong-password-123',
        ])->assertRedirect(route('link-requests.show', 'the-token'));

        expect(User::where('email', 'bola@example.com')->sole()->hasVerifiedEmail())->toBeTrue();
    });

    it('doesn’t verify someone who signs up with a different address', function () {
        $this->get(route('link-requests.show', 'the-token'));

        $this->post(route('register'), [
            'name' => 'Someone Else',
            'email' => 'else@example.com',
            'password' => 'a-Strong-password-123',
            'password_confirmation' => 'a-Strong-password-123',
        ]);

        expect(User::where('email', 'else@example.com')->sole()->hasVerifiedEmail())->toBeFalse();
    });

    it('sends them back to the request after creating their business', function () {
        $owner = User::factory()->create(['email' => 'bola@example.com']);

        $this->actingAs($owner)->get(route('link-requests.show', 'the-token'));

        $this->actingAs($owner)
            ->get(route('businesses.create', ['type' => 'business', 'link_request' => 1]))
            ->assertOk()
            ->assertSee(Js::from(route('link-requests.show', 'the-token'))->toHtml(), escape: false);
    });
});

describe('the firm’s Clients page', function () {
    it('shows requests and how they stand, with controls for the owner', function () {
        PracticeLinkRequest::factory()->for($this->firm, 'practice')->expired()->create(['email' => 'late@example.com']);
        PracticeLinkRequest::factory()->for($this->firm, 'practice')->declined()->create(['email' => 'no@example.com']);

        $this->actingAs($this->firmOwner)
            ->get(route('businesses.clients', [$this->firm, 'tab' => 'requests']))
            ->assertOk()
            ->assertSee('bola@example.com')
            ->assertSee('Sent by Funke Adebayo')
            ->assertSee('Waiting')
            ->assertSee('Expired')
            ->assertSee('Declined')
            ->assertSee('Already on Paycheck')
            ->assertSee("tab: 'requests'", escape: false)
            ->assertSee(Js::from(route('api.v1.businesses.link-requests.store', $this->firm))->toHtml(), escape: false)
            ->assertSee(Js::from(route('api.v1.businesses.link-requests.destroy', [$this->firm, $this->linkRequest]))->toHtml(), escape: false);
    });

    it('shows staff the requests without the controls', function () {
        $staff = User::factory()->create();
        $this->firm->users()->attach($staff, ['role' => BusinessRole::Staff]);

        $this->actingAs($staff)
            ->get(route('businesses.clients', $this->firm))
            ->assertOk()
            ->assertSee('bola@example.com')
            ->assertDontSee('Resend')
            ->assertDontSee('Send request');
    });
});

it('emails a link to the request page', function () {
    Notification::fake();
    Notification::route('mail', 'bola@example.com')->notify(new PracticeLinkRequested($this->linkRequest, 'the-token'));

    Notification::assertSentOnDemand(PracticeLinkRequested::class, function (PracticeLinkRequested $notification, array $channels, AnonymousNotifiable $notifiable): bool {
        $mail = $notification->toMail($notifiable);

        return $mail->subject === 'Adebayo & Co wants to be your accounting firm on '.config('app.name')
            && $mail->actionUrl === route('link-requests.show', 'the-token')
            && str_contains(implode(' ', $mail->introLines), 'Funke Adebayo at Adebayo & Co');
    });
});
