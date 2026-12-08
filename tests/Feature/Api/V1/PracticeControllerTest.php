<?php

use App\Enums\AuditEvent;
use App\Enums\BusinessRole;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;

beforeEach(function () {
    $this->practiceOwner = User::factory()->create();
    $this->practice = Business::factory()->practice()->withMember($this->practiceOwner)->create();

    $this->owner = User::factory()->create();
    $this->staff = User::factory()->create();
    $this->business = Business::factory()->withMember($this->owner)->create(['practice_id' => $this->practice->id, 'practice_linked_at' => now()]);
    $this->business->users()->attach($this->staff, ['role' => BusinessRole::Staff]);
});

it('lets the owner remove the practice after confirming their password', function () {
    $this->actingAs($this->owner)
        ->deleteJson(route('api.v1.businesses.practice.destroy', $this->business), ['password' => 'password'])
        ->assertNoContent();

    expect($this->business->fresh()->practice_id)->toBeNull()
        ->and($this->practiceOwner->roleIn($this->business->fresh()))->toBeNull()
        ->and(AuditLog::where('event', AuditEvent::PracticeRemoved)->sole())
        ->business_id->toBe($this->business->id)
        ->actor_id->toBe($this->owner->id)
        ->and(AuditLog::where('event', AuditEvent::ClientRemoved)->sole()->business_id)->toBe($this->practice->id);
});

it('needs the right password', function () {
    $this->actingAs($this->owner)
        ->deleteJson(route('api.v1.businesses.practice.destroy', $this->business), ['password' => 'wrong-password'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['password' => 'That password is incorrect.']);

    expect($this->business->fresh()->practice_id)->toBe($this->practice->id);
});

it('limits password attempts', function () {
    foreach (range(1, 6) as $attempt) {
        $this->actingAs($this->owner)
            ->deleteJson(route('api.v1.businesses.practice.destroy', $this->business), ['password' => 'wrong-password'])
            ->assertUnprocessable();
    }

    $this->actingAs($this->owner)
        ->deleteJson(route('api.v1.businesses.practice.destroy', $this->business), ['password' => 'password'])
        ->assertTooManyRequests();
});

it('is only for the business owner, not staff or the practice', function (string $who) {
    $this->actingAs($who === 'staff' ? $this->staff : $this->practiceOwner)
        ->deleteJson(route('api.v1.businesses.practice.destroy', $this->business), ['password' => 'password'])
        ->assertForbidden();

    expect($this->business->fresh()->practice_id)->toBe($this->practice->id);
})->with(['staff', 'practice']);

it('returns 404 when the business has no practice', function () {
    $this->business->forceFill(['practice_id' => null])->save();

    $this->actingAs($this->owner)
        ->deleteJson(route('api.v1.businesses.practice.destroy', $this->business), ['password' => 'password'])
        ->assertNotFound();
});

it('shows the practice on the business', function () {
    $this->actingAs($this->practiceOwner)
        ->getJson(route('api.v1.businesses.show', $this->business))
        ->assertOk()
        ->assertJsonPath('data.role', 'accountant')
        ->assertJsonPath('data.practice.id', $this->practice->ulid)
        ->assertJsonPath('data.practice.name', $this->practice->name);
});
