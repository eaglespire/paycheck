<?php

use App\Enums\BusinessRole;
use App\Enums\BusinessType;
use App\Models\Business;
use App\Models\User;
use App\Services\Categories\SeedDefaultCategories;

describe('index', function () {
    it('returns 401 for a guest', function () {
        $this->getJson(route('api.v1.businesses.index'))->assertUnauthorized();
    });

    it('returns 403 for a user who has not verified their email', function () {
        $this->actingAs(User::factory()->unverified()->create())
            ->getJson(route('api.v1.businesses.index'))
            ->assertForbidden();
    });

    it('lists only the businesses the user belongs to, with their role', function () {
        $user = User::factory()->create();
        $owned = Business::factory()->withMember($user, BusinessRole::Owner)->create(['name' => 'Alpha Stores']);
        $staffed = Business::factory()->withMember($user, BusinessRole::Staff)->create(['name' => 'Beta Foods']);
        Business::factory()->withMember(User::factory()->create())->create(['name' => 'Someone Else Ltd']);

        $this->actingAs($user)
            ->getJson(route('api.v1.businesses.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $owned->ulid)
            ->assertJsonPath('data.0.role', 'owner')
            ->assertJsonPath('data.1.id', $staffed->ulid)
            ->assertJsonPath('data.1.role', 'staff');
    });
});

describe('store', function () {
    it('creates the business and makes the user its owner', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('api.v1.businesses.store'), [
            'name' => 'Bakare Logistics Ltd',
            'type' => 'business',
            'is_professional_services' => false,
            'financial_year_start_month' => 4,
            'rc_number' => 'RC 1234567',
            'tin' => '12345678-0001',
        ]);

        $business = Business::sole();

        $response->assertCreated()->assertExactJson([
            'data' => [
                'id' => $business->ulid,
                'type' => 'business',
                'name' => 'Bakare Logistics Ltd',
                'rc_number' => 'RC 1234567',
                'tin' => '12345678-0001',
                'is_professional_services' => false,
                'financial_year_start_month' => 4,
                'role' => 'owner',
                'practice' => null,
                'created_at' => $business->created_at->toIso8601String(),
            ],
        ]);

        expect($business->type)->toBe(BusinessType::Business)
            ->and($user->roleIn($business))->toBe(BusinessRole::Owner);
    });

    it('gives the new business the starter categories', function () {
        $this->actingAs(User::factory()->create())->postJson(route('api.v1.businesses.store'), [
            'name' => 'Bakare Logistics Ltd',
            'type' => 'business',
            'is_professional_services' => false,
            'financial_year_start_month' => 1,
        ])->assertCreated();

        expect(Business::sole()->categories()->pluck('name')->all())
            ->toEqualCanonicalizing(array_keys(SeedDefaultCategories::DEFAULTS));
    });

    it('stores blank registration numbers as null', function () {
        $this->actingAs(User::factory()->create())->postJson(route('api.v1.businesses.store'), [
            'name' => 'Okafor & Co',
            'type' => 'practice',
            'is_professional_services' => true,
            'financial_year_start_month' => 1,
            'rc_number' => '',
            'tin' => '',
        ])->assertCreated();

        expect(Business::sole())
            ->rc_number->toBeNull()
            ->tin->toBeNull();
    });

    it('requires the name, type, tax profile and financial year', function () {
        $this->actingAs(User::factory()->create())
            ->postJson(route('api.v1.businesses.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name' => 'The name field is required.',
                'type' => 'The type field is required.',
                'is_professional_services' => 'The is professional services field is required.',
                'financial_year_start_month' => 'The financial year start month field is required.',
            ]);

        $this->assertDatabaseEmpty('businesses');
    });

    it('rejects invalid values', function (string $field, mixed $value, string $message) {
        $payload = array_merge([
            'name' => 'Bakare Logistics Ltd',
            'type' => 'business',
            'is_professional_services' => false,
            'financial_year_start_month' => 1,
        ], [$field => $value]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('api.v1.businesses.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field => $message]);

        $this->assertDatabaseEmpty('businesses');
    })->with([
        'unknown type' => ['type', 'charity', 'The selected type is invalid.'],
        'month 13' => ['financial_year_start_month', 13, 'Choose a month between January and December.'],
        'month 0' => ['financial_year_start_month', 0, 'Choose a month between January and December.'],
        'letters in TIN' => ['tin', 'ABC-123', 'The TIN may only contain numbers and dashes.'],
        'long RC number' => ['rc_number', str_repeat('1', 21), 'The rc number field must not be greater than 20 characters.'],
    ]);
});

describe('show', function () {
    it('shows a business to one of its members', function () {
        $user = User::factory()->create();
        $business = Business::factory()->withMember($user, BusinessRole::Accountant)->create();

        $this->actingAs($user)
            ->getJson(route('api.v1.businesses.show', $business))
            ->assertOk()
            ->assertJsonPath('data.id', $business->ulid)
            ->assertJsonPath('data.role', 'accountant');
    });

    it('returns 404 for a business the user does not belong to', function () {
        $business = Business::factory()->withMember(User::factory()->create())->create();

        $this->actingAs(User::factory()->create())
            ->getJson(route('api.v1.businesses.show', $business))
            ->assertNotFound();
    });

    it('returns 404 for an id that is not a valid ULID', function () {
        $this->actingAs(User::factory()->create())
            ->getJson('/api/v1/businesses/1')
            ->assertNotFound();
    });
});
