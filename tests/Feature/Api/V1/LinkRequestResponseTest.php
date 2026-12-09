<?php

use App\Enums\AuditEvent;
use App\Enums\BusinessRole;
use App\Enums\LinkRequestStatus;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\PracticeLinkRequest;
use App\Models\User;

beforeEach(function () {
    $this->firmStaff = User::factory()->create();
    $this->firm = Business::factory()->practice()->withMember(User::factory()->create())->create(['name' => 'Adebayo & Co']);
    $this->firm->users()->attach($this->firmStaff, ['role' => BusinessRole::Staff]);

    $this->owner = User::factory()->create(['email' => 'bola@example.com']);
    $this->business = Business::factory()->withMember($this->owner)->create(['name' => 'Bola Bakes']);

    $this->linkRequest = PracticeLinkRequest::factory()->for($this->firm, 'practice')->withToken('the-token')
        ->create(['email' => 'bola@example.com']);
});

describe('accept', function () {
    it('makes the firm the accountant for the chosen business', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.link-requests.accept'), ['token' => 'the-token', 'business' => $this->business->ulid])
            ->assertOk()
            ->assertJsonPath('data.id', $this->business->ulid)
            ->assertJsonPath('data.practice.name', 'Adebayo & Co');

        expect($this->business->fresh()->practice_id)->toBe($this->firm->id)
            ->and($this->firmStaff->roleIn($this->business->fresh()))->toBe(BusinessRole::Accountant)
            ->and($this->linkRequest->fresh())
            ->status->toBe(LinkRequestStatus::Accepted)
            ->business_id->toBe($this->business->id)
            ->responded_by_id->toBe($this->owner->id)
            ->and(AuditLog::where('event', AuditEvent::LinkRequestAccepted)->sole()->business_id)->toBe($this->firm->id)
            ->and(AuditLog::where('event', AuditEvent::PracticeLinked)->sole()->business_id)->toBe($this->business->id);
    });

    it('replaces the business’s previous firm', function () {
        $oldFirmStaff = User::factory()->create();
        $oldFirm = Business::factory()->practice()->withMember($oldFirmStaff)->create();
        $this->business->forceFill(['practice_id' => $oldFirm->id])->save();

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.link-requests.accept'), ['token' => 'the-token', 'business' => $this->business->ulid])
            ->assertOk();

        expect($this->business->fresh()->practice_id)->toBe($this->firm->id)
            ->and($oldFirmStaff->roleIn($this->business->fresh()))->toBeNull()
            ->and(AuditLog::where('event', AuditEvent::ClientRemoved)->sole()->business_id)->toBe($oldFirm->id);
    });

    it('verifies the owner’s email, since the link was sent there', function () {
        $this->owner->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.link-requests.accept'), ['token' => 'the-token', 'business' => $this->business->ulid])
            ->assertOk();

        expect($this->owner->fresh()->hasVerifiedEmail())->toBeTrue();
    });

    it('only works for the address it was sent to', function () {
        $someoneElse = User::factory()->create();
        Business::factory()->withMember($someoneElse)->create();

        $this->actingAs($someoneElse)
            ->postJson(route('api.v1.link-requests.accept'), ['token' => 'the-token', 'business' => $this->business->ulid])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['token' => 'This request was sent to a different email address.']);

        expect($this->business->fresh()->practice_id)->toBeNull();
    });

    it('only links a business the person owns', function (string $case) {
        $target = match ($case) {
            'staff' => tap(Business::factory()->create(), fn (Business $business) => $business->users()->attach($this->owner, ['role' => BusinessRole::Staff])),
            'firm' => Business::factory()->practice()->withMember($this->owner)->create(),
            'stranger' => Business::factory()->create(),
        };

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.link-requests.accept'), ['token' => 'the-token', 'business' => $target->ulid])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['business' => 'Choose one of the businesses you own.']);

        expect($target->fresh()->practice_id)->toBeNull()
            ->and($this->linkRequest->fresh()->isOpen())->toBeTrue();
    })->with(['staff', 'firm', 'stranger']);

    it('refuses an expired, answered or unknown request', function (string $case) {
        match ($case) {
            'expired' => $this->linkRequest->forceFill(['expires_at' => now()->subMinute()])->save(),
            'declined' => $this->linkRequest->forceFill(['status' => LinkRequestStatus::Declined])->save(),
            'accepted' => $this->linkRequest->forceFill(['status' => LinkRequestStatus::Accepted])->save(),
            'unknown' => null,
        };

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.link-requests.accept'), ['token' => $case === 'unknown' ? 'wrong-token' : 'the-token', 'business' => $this->business->ulid])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['token' => 'This request is no longer open. Ask the accounting firm to send a new one.']);

        expect($this->business->fresh()->practice_id)->toBeNull();
    })->with(['expired', 'declined', 'accepted', 'unknown']);

    it('needs a signed-in user', function () {
        $this->postJson(route('api.v1.link-requests.accept'), ['token' => 'the-token', 'business' => $this->business->ulid])
            ->assertUnauthorized();
    });
});

describe('decline', function () {
    it('turns the request down without linking anything', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.link-requests.decline'), ['token' => 'the-token'])
            ->assertNoContent();

        expect($this->linkRequest->fresh()->status)->toBe(LinkRequestStatus::Declined)
            ->and($this->business->fresh()->practice_id)->toBeNull()
            ->and(AuditLog::where('event', AuditEvent::LinkRequestDeclined)->sole())
            ->business_id->toBe($this->firm->id)
            ->actor_id->toBe($this->owner->id);
    });

    it('can’t be answered twice', function () {
        $this->actingAs($this->owner)->postJson(route('api.v1.link-requests.decline'), ['token' => 'the-token'])->assertNoContent();

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.link-requests.accept'), ['token' => 'the-token', 'business' => $this->business->ulid])
            ->assertUnprocessable();

        expect($this->business->fresh()->practice_id)->toBeNull();
    });

    it('only works for the address it was sent to', function () {
        $this->actingAs(User::factory()->create())
            ->postJson(route('api.v1.link-requests.decline'), ['token' => 'the-token'])
            ->assertUnprocessable();

        expect($this->linkRequest->fresh()->isOpen())->toBeTrue();
    });
});
