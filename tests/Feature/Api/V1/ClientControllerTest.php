<?php

use App\Enums\AuditEvent;
use App\Enums\BusinessRole;
use App\Enums\SubscriptionStatus;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\User;

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'Funke Adebayo']);
    $this->staff = User::factory()->create();
    $this->practice = Business::factory()->practice()->withMember($this->owner)->create(['name' => 'Adebayo & Co']);
    $this->practice->users()->attach($this->staff, ['role' => BusinessRole::Staff]);
    Subscription::factory()->for($this->practice)->active()->create();
});

describe('index', function () {
    it('lists the clients for anyone in the practice, with who pays', function () {
        $clientOwner = User::factory()->create(['name' => 'Bola Ade', 'email' => 'bola@example.com']);
        $selfPaying = Business::factory()->withMember($clientOwner)->create(['name' => 'Bola Bakes', 'practice_id' => $this->practice->id]);
        Subscription::factory()->for($selfPaying)->active()->create();
        $covered = Business::factory()->withMember($this->owner)->create(['name' => 'Akin Motors', 'practice_id' => $this->practice->id]);
        Subscription::factory()->for($covered)->expired()->create();
        Business::factory()->create(['name' => 'Not A Client']);

        $this->actingAs($this->staff)
            ->getJson(route('api.v1.businesses.clients.index', $this->practice))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Akin Motors')
            ->assertJsonPath('data.0.paid_by', 'practice')
            ->assertJsonPath('data.0.has_access', true)
            ->assertJsonPath('data.1.name', 'Bola Bakes')
            ->assertJsonPath('data.1.paid_by', 'client')
            ->assertJsonPath('data.1.owner.email', 'bola@example.com');
    });

    it('is only for accounting practices', function () {
        $business = Business::factory()->withMember($this->owner)->create();

        $this->actingAs($this->owner)
            ->getJson(route('api.v1.businesses.clients.index', $business))
            ->assertForbidden();
    });

    it('hides the practice from outsiders', function () {
        $this->actingAs(User::factory()->create())
            ->getJson(route('api.v1.businesses.clients.index', $this->practice))
            ->assertNotFound();
    });
});

describe('store', function () {
    it('creates a client owned by the practice’s owner and covered by its plan', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.clients.store', $this->practice), [
                'name' => 'Okafor Pharmacy',
                'is_professional_services' => false,
                'financial_year_start_month' => 4,
                'tin' => '12345678-0001',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Okafor Pharmacy')
            ->assertJsonPath('data.paid_by', 'practice')
            ->assertJsonPath('data.owner.name', 'Funke Adebayo');

        $client = Business::where('name', 'Okafor Pharmacy')->sole();

        expect($client->practice_id)->toBe($this->practice->id)
            ->and($client->practice_linked_at)->not->toBeNull()
            ->and($client->financial_year_start_month)->toBe(4)
            ->and($this->owner->businesses()->whereKey($client->id)->first()->membership->role)->toBe(BusinessRole::Owner)
            ->and($client->subscription->status)->toBe(SubscriptionStatus::Expired)
            ->and($client->hasActiveSubscription())->toBeTrue()
            ->and($this->staff->roleIn($client))->toBe(BusinessRole::Accountant);
    });

    it('logs the link in both businesses', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.clients.store', $this->practice), ['name' => 'Okafor Pharmacy', 'is_professional_services' => false, 'financial_year_start_month' => 1])
            ->assertCreated();

        $client = Business::where('name', 'Okafor Pharmacy')->sole();

        expect(AuditLog::where('event', AuditEvent::ClientAdded)->sole())
            ->business_id->toBe($this->practice->id)
            ->actor_id->toBe($this->owner->id)
            ->and(AuditLog::where('event', AuditEvent::PracticeLinked)->sole()->business_id)->toBe($client->id);
    });

    it('cannot make a client into another practice', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.clients.store', $this->practice), ['name' => 'Another Firm', 'type' => 'practice', 'is_professional_services' => false, 'financial_year_start_month' => 1])
            ->assertCreated();

        expect(Business::where('name', 'Another Firm')->sole()->isPractice())->toBeFalse();
    });

    it('validates the details', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.clients.store', $this->practice), ['name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    });

    it('checks the CAC number and TIN like any business', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.clients.store', $this->practice), [
                'name' => 'Okafor Pharmacy',
                'is_professional_services' => false,
                'financial_year_start_month' => 1,
                'rc_number' => 'RC',
                'tin' => '123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['rc_number', 'tin']);
    });

    it('is only for the practice’s owner', function () {
        $this->actingAs($this->staff)
            ->postJson(route('api.v1.businesses.clients.store', $this->practice), ['name' => 'Okafor Pharmacy', 'is_professional_services' => false, 'financial_year_start_month' => 1])
            ->assertForbidden();

        expect(Business::where('name', 'Okafor Pharmacy')->exists())->toBeFalse();
    });
});

describe('destroy', function () {
    beforeEach(function () {
        $this->clientOwner = User::factory()->create();
        $this->client = Business::factory()->withMember($this->clientOwner)->create(['name' => 'Bola Bakes', 'practice_id' => $this->practice->id, 'practice_linked_at' => now()]);
    });

    it('lets the owner stop managing a client after confirming their password', function () {
        $this->actingAs($this->owner)
            ->deleteJson(route('api.v1.businesses.clients.destroy', [$this->practice, $this->client]), ['password' => 'password'])
            ->assertNoContent();

        expect($this->client->fresh())
            ->practice_id->toBeNull()
            ->practice_linked_at->toBeNull()
            ->and($this->staff->roleIn($this->client->fresh()))->toBeNull()
            ->and(AuditLog::where('event', AuditEvent::ClientRemoved)->sole()->business_id)->toBe($this->practice->id)
            ->and(AuditLog::where('event', AuditEvent::PracticeRemoved)->sole()->business_id)->toBe($this->client->id);
    });

    it('needs the right password', function () {
        $this->actingAs($this->owner)
            ->deleteJson(route('api.v1.businesses.clients.destroy', [$this->practice, $this->client]), ['password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'That password is incorrect.']);

        expect($this->client->fresh()->practice_id)->toBe($this->practice->id);
    });

    it('limits password attempts', function () {
        foreach (range(1, 6) as $attempt) {
            $this->actingAs($this->owner)
                ->deleteJson(route('api.v1.businesses.clients.destroy', [$this->practice, $this->client]), ['password' => 'wrong-password'])
                ->assertUnprocessable();
        }

        $this->actingAs($this->owner)
            ->deleteJson(route('api.v1.businesses.clients.destroy', [$this->practice, $this->client]), ['password' => 'password'])
            ->assertTooManyRequests();
    });

    it('is only for the practice’s owner', function () {
        $this->actingAs($this->staff)
            ->deleteJson(route('api.v1.businesses.clients.destroy', [$this->practice, $this->client]), ['password' => 'password'])
            ->assertForbidden();

        expect($this->client->fresh()->practice_id)->toBe($this->practice->id);
    });

    it('cannot reach a business that is not a client', function () {
        $stranger = Business::factory()->create();

        $this->actingAs($this->owner)
            ->deleteJson(route('api.v1.businesses.clients.destroy', [$this->practice, $stranger]), ['password' => 'password'])
            ->assertNotFound();
    });
});
