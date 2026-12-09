<?php

use App\Enums\AuditEvent;
use App\Enums\BusinessRole;
use App\Enums\LinkRequestStatus;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\PracticeLinkRequest;
use App\Models\User;
use App\Notifications\PracticeLinkRequested;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();

    $this->owner = User::factory()->create(['name' => 'Funke Adebayo']);
    $this->staff = User::factory()->create();
    $this->firm = Business::factory()->practice()->withMember($this->owner)->create(['name' => 'Adebayo & Co']);
    $this->firm->users()->attach($this->staff, ['role' => BusinessRole::Staff]);
});

describe('store', function () {
    it('emails the owner a request and logs it', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.link-requests.store', $this->firm), ['email' => ' Bola@Example.com '])
            ->assertCreated()
            ->assertJsonPath('data.email', 'bola@example.com')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.requested_by.name', 'Funke Adebayo');

        $linkRequest = PracticeLinkRequest::sole();

        expect($linkRequest->practice_id)->toBe($this->firm->id)
            ->and($linkRequest->expires_at->isSameDay(now()->addDays(7)))->toBeTrue()
            ->and(AuditLog::where('event', AuditEvent::LinkRequestSent)->sole())
            ->business_id->toBe($this->firm->id)
            ->actor_id->toBe($this->owner->id);

        Notification::assertSentOnDemand(
            PracticeLinkRequested::class,
            fn (PracticeLinkRequested $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'bola@example.com',
        );
    });

    it('answers the same whether or not the address has an account', function () {
        User::factory()->create(['email' => 'known@example.com']);

        $known = $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.link-requests.store', $this->firm), ['email' => 'known@example.com'])
            ->assertCreated()
            ->json('data');
        $unknown = $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.link-requests.store', $this->firm), ['email' => 'nobody@example.com'])
            ->assertCreated()
            ->json('data');

        expect(array_keys($known))->toBe(array_keys($unknown))
            ->and($known['status'])->toBe($unknown['status']);
    });

    it('replaces an earlier request to the same address', function () {
        $old = PracticeLinkRequest::factory()->for($this->firm, 'practice')->withToken('old-token')->declined()
            ->create(['email' => 'bola@example.com']);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.link-requests.store', $this->firm), ['email' => 'bola@example.com'])
            ->assertCreated()
            ->assertJsonPath('data.id', $old->ulid)
            ->assertJsonPath('data.status', 'pending');

        expect(PracticeLinkRequest::findByToken('old-token'))->toBeNull()
            ->and(AuditLog::where('event', AuditEvent::LinkRequestResent)->exists())->toBeTrue();
    });

    it('needs a valid email address', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.link-requests.store', $this->firm), ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Enter a valid email address.']);

        Notification::assertNothingSent();
    });

    it('is only for the firm’s owner', function () {
        $this->actingAs($this->staff)
            ->postJson(route('api.v1.businesses.link-requests.store', $this->firm), ['email' => 'bola@example.com'])
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->postJson(route('api.v1.businesses.link-requests.store', $this->firm), ['email' => 'bola@example.com'])
            ->assertNotFound();

        expect(PracticeLinkRequest::count())->toBe(0);
    });

    it('is only for accounting firms', function () {
        $business = Business::factory()->withMember($this->owner)->create();

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.link-requests.store', $business), ['email' => 'bola@example.com'])
            ->assertForbidden();
    });
});

describe('index', function () {
    it('shows everyone in the firm the requests that haven’t been accepted', function () {
        PracticeLinkRequest::factory()->for($this->firm, 'practice')->create(['email' => 'waiting@example.com', 'updated_at' => now()->subDays(1)]);
        PracticeLinkRequest::factory()->for($this->firm, 'practice')->expired()->create(['email' => 'expired@example.com', 'updated_at' => now()->subDays(2)]);
        PracticeLinkRequest::factory()->for($this->firm, 'practice')->declined()->create(['email' => 'declined@example.com', 'updated_at' => now()->subDays(3)]);
        PracticeLinkRequest::factory()->for($this->firm, 'practice')->create(['email' => 'accepted@example.com', 'status' => LinkRequestStatus::Accepted]);
        PracticeLinkRequest::factory()->create(['email' => 'other-firm@example.com']);

        $this->actingAs($this->staff)
            ->getJson(route('api.v1.businesses.link-requests.index', $this->firm))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.status', 'pending')
            ->assertJsonPath('data.1.status', 'expired')
            ->assertJsonPath('data.2.status', 'declined');
    });
});

describe('resend and cancel', function () {
    beforeEach(function () {
        $this->linkRequest = PracticeLinkRequest::factory()->for($this->firm, 'practice')->expired()->withToken('first-token')
            ->create(['email' => 'bola@example.com']);
    });

    it('resends with a fresh link and expiry', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.link-requests.resend', [$this->firm, $this->linkRequest]))
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');

        expect(PracticeLinkRequest::findByToken('first-token'))->toBeNull()
            ->and($this->linkRequest->fresh()->isOpen())->toBeTrue();

        Notification::assertSentOnDemandTimes(PracticeLinkRequested::class, 1);
    });

    it('cancels so the link stops working', function () {
        $this->actingAs($this->owner)
            ->deleteJson(route('api.v1.businesses.link-requests.destroy', [$this->firm, $this->linkRequest]))
            ->assertNoContent();

        expect(PracticeLinkRequest::count())->toBe(0)
            ->and(AuditLog::where('event', AuditEvent::LinkRequestCancelled)->sole()->business_id)->toBe($this->firm->id);
    });

    it('is only for the firm’s owner', function () {
        $this->actingAs($this->staff)
            ->postJson(route('api.v1.businesses.link-requests.resend', [$this->firm, $this->linkRequest]))
            ->assertForbidden();
        $this->actingAs($this->staff)
            ->deleteJson(route('api.v1.businesses.link-requests.destroy', [$this->firm, $this->linkRequest]))
            ->assertForbidden();

        expect($this->linkRequest->fresh())->not->toBeNull();
    });

    it('can’t reach another firm’s request', function () {
        $otherRequest = PracticeLinkRequest::factory()->create();

        $this->actingAs($this->owner)
            ->deleteJson(route('api.v1.businesses.link-requests.destroy', [$this->firm, $otherRequest]))
            ->assertNotFound();
    });
});
