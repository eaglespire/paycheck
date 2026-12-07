<?php

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\User;
use App\Notifications\InvitedToBusiness;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();

    $this->owner = User::factory()->create(['name' => 'Tunde Bakare']);
    $this->business = Business::factory()->withMember($this->owner)->create(['name' => 'Bakare Logistics']);
});

describe('store', function () {
    it('invites someone by email and emails them a link', function () {
        $this->freezeTime();

        $response = $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.invitations.store', $this->business), [
                'email' => '  Bisi@Example.com ',
                'role' => 'accountant',
            ]);

        $invitation = BusinessInvitation::sole();

        $response->assertCreated()->assertExactJson([
            'data' => [
                'id' => $invitation->ulid,
                'email' => 'bisi@example.com',
                'role' => 'accountant',
                'is_expired' => false,
                'expires_at' => now()->addDays(7)->toIso8601String(),
                'created_at' => now()->toIso8601String(),
            ],
        ]);

        expect($invitation)
            ->business_id->toBe($this->business->id)
            ->invited_by_id->toBe($this->owner->id)
            ->role->toBe(BusinessRole::Accountant);

        Notification::assertSentOnDemand(
            InvitedToBusiness::class,
            function (InvitedToBusiness $notification, array $channels, AnonymousNotifiable $notifiable) use ($invitation) {
                return $notifiable->routes['mail'] === 'bisi@example.com'
                    && $invitation->token_hash === BusinessInvitation::hashToken($notification->token);
            },
        );
    });

    it('replaces an earlier invitation to the same address', function () {
        $earlier = BusinessInvitation::factory()->for($this->business)->withToken('old-token')->create(['email' => 'bisi@example.com']);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.invitations.store', $this->business), ['email' => 'bisi@example.com', 'role' => 'staff'])
            ->assertCreated()
            ->assertJsonPath('data.id', $earlier->ulid);

        expect(BusinessInvitation::count())->toBe(1)
            ->and(BusinessInvitation::findByToken('old-token'))->toBeNull();
    });

    it('rejects someone who is already a member', function () {
        $member = User::factory()->create(['email' => 'bisi@example.com']);
        $this->business->users()->attach($member, ['role' => BusinessRole::Staff]);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.invitations.store', $this->business), ['email' => 'BISI@example.com', 'role' => 'staff'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'This person is already a member of the business.']);

        Notification::assertNothingSent();
    });

    it('does not allow inviting a second owner', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.invitations.store', $this->business), ['email' => 'bisi@example.com', 'role' => 'owner'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role' => 'Choose Staff or Accountant.']);
    });

    it('requires a valid email and role', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.invitations.store', $this->business), ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'role']);
    });

    it('refuses members who are not the owner', function (BusinessRole $role) {
        $member = User::factory()->create();
        $this->business->users()->attach($member, ['role' => $role]);

        $this->actingAs($member)
            ->postJson(route('api.v1.businesses.invitations.store', $this->business), ['email' => 'bisi@example.com', 'role' => 'staff'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Only the business owner can do this.');

        expect(BusinessInvitation::count())->toBe(0);
    })->with([BusinessRole::Staff, BusinessRole::Accountant]);

    it('hides the business from outsiders', function () {
        $this->actingAs(User::factory()->create())
            ->postJson(route('api.v1.businesses.invitations.store', $this->business), ['email' => 'bisi@example.com', 'role' => 'staff'])
            ->assertNotFound();
    });

    it('limits how many invitations one person can send per hour', function () {
        config(['businesses.invitations.per_hour' => 2]);

        foreach (['a@example.com', 'b@example.com'] as $email) {
            $this->actingAs($this->owner)
                ->postJson(route('api.v1.businesses.invitations.store', $this->business), ['email' => $email, 'role' => 'staff'])
                ->assertCreated();
        }

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.invitations.store', $this->business), ['email' => 'c@example.com', 'role' => 'staff'])
            ->assertTooManyRequests();
    });
});

describe('index', function () {
    it('lists pending invitations for the owner, newest first', function () {
        $older = BusinessInvitation::factory()->for($this->business)->create(['created_at' => now()->subDay()]);
        $newer = BusinessInvitation::factory()->for($this->business)->expired()->create();
        BusinessInvitation::factory()->create();

        $this->actingAs($this->owner)
            ->getJson(route('api.v1.businesses.invitations.index', $this->business))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->ulid)
            ->assertJsonPath('data.0.is_expired', true)
            ->assertJsonPath('data.1.id', $older->ulid);
    });

    it('is not available to staff', function () {
        $staff = User::factory()->create();
        $this->business->users()->attach($staff, ['role' => BusinessRole::Staff]);

        $this->actingAs($staff)
            ->getJson(route('api.v1.businesses.invitations.index', $this->business))
            ->assertForbidden();
    });
});

describe('resend', function () {
    it('sends a fresh link with a new expiry date and kills the old link', function () {
        $invitation = BusinessInvitation::factory()->for($this->business)->expired()->withToken('old-token')->create([
            'email' => 'bisi@example.com',
            'role' => BusinessRole::Accountant,
        ]);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.invitations.resend', [$this->business, $invitation]))
            ->assertOk()
            ->assertJsonPath('data.is_expired', false)
            ->assertJsonPath('data.role', 'accountant');

        expect(BusinessInvitation::findByToken('old-token'))->toBeNull();
        Notification::assertSentOnDemandTimes(InvitedToBusiness::class, 1);
    });

    it('returns 404 for an invitation that belongs to another business', function () {
        $otherInvitation = BusinessInvitation::factory()->create();

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.invitations.resend', [$this->business, $otherInvitation]))
            ->assertNotFound();

        Notification::assertNothingSent();
    });
});

describe('destroy', function () {
    it('cancels the invitation', function () {
        $invitation = BusinessInvitation::factory()->for($this->business)->create();

        $this->actingAs($this->owner)
            ->deleteJson(route('api.v1.businesses.invitations.destroy', [$this->business, $invitation]))
            ->assertNoContent();

        $this->assertModelMissing($invitation);
    });

    it('is not available to staff', function () {
        $staff = User::factory()->create();
        $this->business->users()->attach($staff, ['role' => BusinessRole::Staff]);
        $invitation = BusinessInvitation::factory()->for($this->business)->create();

        $this->actingAs($staff)
            ->deleteJson(route('api.v1.businesses.invitations.destroy', [$this->business, $invitation]))
            ->assertForbidden();

        $this->assertModelExists($invitation);
    });
});
