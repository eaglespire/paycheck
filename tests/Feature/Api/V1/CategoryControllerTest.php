<?php

use App\Enums\AuditEvent;
use App\Enums\BusinessRole;
use App\Enums\CategorySource;
use App\Enums\TransactionDirection;
use App\Models\AuditLog;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Category;
use App\Models\CategoryRule;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Categories\SeedDefaultCategories;

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'Bola Ade']);
    $this->business = Business::factory()->withMember($this->owner)->create();
    Subscription::factory()->for($this->business)->create();
    app(SeedDefaultCategories::class)->handle($this->business);
    $this->account = BankAccount::factory()->for($this->business)->create();

    $this->category = fn (string $name): Category => $this->business->categories()->where('name', $name)->sole();
    $this->row = fn (string $narration, array $attributes = []) => Transaction::factory()->for($this->account)->create([
        'narration' => $narration,
        'direction' => TransactionDirection::Debit,
        ...$attributes,
    ]);
});

describe('categories', function () {
    it('lists the categories with how many rows each holds', function () {
        ($this->row)('RENT', ['category_id' => ($this->category)('Rent')->id]);

        $this->actingAs($this->owner)
            ->getJson(route('api.v1.businesses.categories.index', $this->business))
            ->assertOk()
            ->assertJsonCount(count(SeedDefaultCategories::DEFAULTS), 'data')
            ->assertJsonFragment(['name' => 'Rent', 'kind' => 'expense', 'archived' => false, 'transactions_count' => 1]);
    });

    it('adds a category', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.categories.store', $this->business), ['name' => '  POS   sales ', 'kind' => 'income'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'POS sales')
            ->assertJsonPath('data.kind', 'income');

        expect(AuditLog::where('event', AuditEvent::CategoryAdded)->sole()->description())->toBe('Bola Ade added the category “POS sales”');
    });

    it('won’t add a second category with the same name', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.categories.store', $this->business), ['name' => 'Rent', 'kind' => 'expense'])
            ->assertJsonValidationErrors(['name' => 'There’s already a category with this name.']);
    });

    it('renames, archives and brings back a category', function () {
        $rent = ($this->category)('Rent');
        $update = fn (array $data) => $this->actingAs($this->owner)->patchJson(route('api.v1.businesses.categories.update', [$this->business, $rent]), $data);

        $update(['name' => 'Office rent'])->assertOk()->assertJsonPath('data.name', 'Office rent');
        $update(['archived' => true])->assertOk()->assertJsonPath('data.archived', true);
        $update(['archived' => false])->assertOk()->assertJsonPath('data.archived', false);

        expect(AuditLog::pluck('event')->all())->toBe([AuditEvent::CategoryRenamed, AuditEvent::CategoryArchived, AuditEvent::CategoryRestored]);
    });

    it('deletes a category no row uses, with its rules', function () {
        $rent = ($this->category)('Rent');
        CategoryRule::factory()->for($this->business)->create(['category_id' => $rent->id]);

        $this->actingAs($this->owner)
            ->deleteJson(route('api.v1.businesses.categories.destroy', [$this->business, $rent]))
            ->assertNoContent();

        expect(Category::find($rent->id))->toBeNull()
            ->and(CategoryRule::count())->toBe(0);
    });

    it('asks for a category in use to be archived instead', function () {
        $rent = ($this->category)('Rent');
        ($this->row)('RENT', ['category_id' => $rent->id]);

        $this->actingAs($this->owner)
            ->deleteJson(route('api.v1.businesses.categories.destroy', [$this->business, $rent]))
            ->assertConflict()
            ->assertJsonPath('message', '1 row is in this category. Archive it instead, so the row keeps its category.');
    });
});

describe('rules', function () {
    it('remembers a rule and files the matching rows, leaving people’s own choices', function () {
        $airtime = ($this->category)('Airtime & data');
        $plain = ($this->row)('MTN VTU 0803');
        $auto = ($this->row)('MTN DATA', ['category_id' => ($this->category)('Bank charges')->id, 'category_source' => CategorySource::BuiltIn]);
        $chosen = ($this->row)('MTN ANNUAL FEE', ['category_id' => ($this->category)('Rent')->id, 'category_source' => CategorySource::Manual]);
        $moneyIn = ($this->row)('MTN REFUND', ['direction' => TransactionDirection::Credit]);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.category-rules.store', $this->business), [
                'category' => $airtime->ulid,
                'direction' => 'debit',
                'phrase' => 'mtn',
            ])
            ->assertCreated()
            ->assertJsonPath('data.phrase', 'MTN')
            ->assertJsonPath('data.category.name', 'Airtime & data')
            ->assertJsonPath('meta.applied', 2);

        expect($plain->refresh()->category_id)->toBe($airtime->id)
            ->and($plain->category_source)->toBe(CategorySource::Rule)
            ->and($auto->refresh()->category_id)->toBe($airtime->id)
            ->and($chosen->refresh()->category->name)->toBe('Rent')
            ->and($moneyIn->refresh()->category_id)->toBeNull()
            ->and(AuditLog::where('event', AuditEvent::CategoryRuleAdded)->sole()->description())
            ->toBe('Bola Ade filed rows containing “MTN” under Airtime & data, starting with 2 rows');
    });

    it('points an existing phrase at the new category', function () {
        CategoryRule::factory()->for($this->business)->create(['category_id' => ($this->category)('Rent')->id, 'phrase' => 'MTN']);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.category-rules.store', $this->business), [
                'category' => ($this->category)('Airtime & data')->ulid,
                'direction' => 'debit',
                'phrase' => 'MTN',
            ])
            ->assertOk();

        expect(CategoryRule::sole()->category->name)->toBe('Airtime & data');
    });

    it('refuses a rule whose category doesn’t fit, or has no words', function (array $data, string $field, string $message) {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.category-rules.store', $this->business), [
                'category' => ($this->category)('Sales')->ulid,
                'direction' => 'credit',
                'phrase' => 'ADA',
                ...$data,
            ])
            ->assertJsonValidationErrors([$field => $message]);
    })->with([
        'income for money out' => [['direction' => 'debit'], 'category', '“Sales” is an income category, so it’s only for money in.'],
        'only punctuation' => [['phrase' => ' / - '], 'phrase', 'Enter words from the description.'],
    ]);

    it('lists and forgets rules, keeping the rows’ categories', function () {
        $rent = ($this->category)('Rent');
        $rule = CategoryRule::factory()->for($this->business)->create(['category_id' => $rent->id, 'phrase' => 'LANDLORD']);
        $row = ($this->row)('TRF TO LANDLORD', ['category_id' => $rent->id, 'category_source' => CategorySource::Rule]);

        $this->actingAs($this->owner)
            ->getJson(route('api.v1.businesses.category-rules.index', $this->business))
            ->assertOk()
            ->assertJsonPath('data.0.phrase', 'LANDLORD');

        $this->actingAs($this->owner)
            ->deleteJson(route('api.v1.businesses.category-rules.destroy', [$this->business, $rule]))
            ->assertNoContent();

        expect(CategoryRule::count())->toBe(0)
            ->and($row->refresh()->category_id)->toBe($rent->id);
    });
});

describe('who can manage categories', function () {
    it('lets the owner and the accountant in, keeps staff out and hides the business from outsiders', function (?BusinessRole $role, int $status) {
        $user = User::factory()->create();
        if ($role !== null) {
            $this->business->users()->attach($user, ['role' => $role]);
        }

        $this->actingAs($user)
            ->postJson(route('api.v1.businesses.categories.store', $this->business), ['name' => 'Fuel', 'kind' => 'expense'])
            ->assertStatus($status);
    })->with([
        'accountant' => [BusinessRole::Accountant, 201],
        'staff' => [BusinessRole::Staff, 403],
        'outsider' => [null, 404],
    ]);

    it('doesn’t find another business’s category through this business', function () {
        $this->actingAs($this->owner)
            ->patchJson(route('api.v1.businesses.categories.update', [$this->business, Category::factory()->create()]), ['name' => 'Mine'])
            ->assertNotFound();
    });

    it('makes categories read-only when the plan has ended', function () {
        $this->business->subscription->update(['status' => 'expired']);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.category-rules.store', $this->business), [
                'category' => ($this->category)('Rent')->ulid, 'direction' => 'debit', 'phrase' => 'LANDLORD',
            ])
            ->assertPaymentRequired();
    });
});
