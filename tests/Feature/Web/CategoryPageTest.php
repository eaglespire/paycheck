<?php

use App\Enums\BusinessRole;
use App\Enums\TransactionDirection;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\CategoryRule;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Categories\SeedDefaultCategories;
use Illuminate\Support\Js;

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'Bola Ade']);
    $this->business = Business::factory()->withMember($this->owner)->create();
    Subscription::factory()->for($this->business)->create();
    app(SeedDefaultCategories::class)->handle($this->business);
});

it('shows the categories by kind with their row counts, and the rules', function () {
    $sales = $this->business->categories()->where('name', 'Sales')->sole();
    $account = BankAccount::factory()->for($this->business)->create();
    Transaction::factory()->for($account)->count(2)->create(['category_id' => $sales->id, 'direction' => TransactionDirection::Credit]);
    CategoryRule::factory()->for($this->business)->for($sales)->create(['phrase' => 'TRF FROM ADA OKAFOR', 'direction' => TransactionDirection::Credit, 'created_by' => $this->owner->id]);

    $this->actingAs($this->owner)
        ->get(route('businesses.categories', $this->business))
        ->assertOk()
        ->assertSeeInOrder(['Income', 'Sales', '2 rows', 'Expenses', 'Rent', '0 rows', 'Transfers', 'Financing'])
        ->assertSeeInOrder(['Rules', 'Money in containing', 'TRF FROM ADA OKAFOR', 'Sales', 'Added by Bola Ade'])
        ->assertSee(Js::from(route('api.v1.businesses.categories.store', $this->business))->toHtml(), escape: false);
});

it('only offers to delete a category no row uses', function () {
    $sales = $this->business->categories()->where('name', 'Sales')->sole();
    Transaction::factory()->for(BankAccount::factory()->for($this->business))->create(['category_id' => $sales->id]);

    $this->actingAs($this->owner)
        ->get(route('businesses.categories', $this->business))
        ->assertSee('aria-label="Delete Rent"', escape: false)
        ->assertDontSee('aria-label="Delete Sales"', escape: false);
});

it('tucks archived categories away', function () {
    $this->business->categories()->where('name', 'Rent')->update(['archived_at' => now()]);

    $this->actingAs($this->owner)
        ->get(route('businesses.categories', $this->business))
        ->assertSee('Show 1 archived category')
        ->assertSee('Restore');
});

it('hides the controls on a read-only business', function () {
    $this->business->subscription->update(['status' => 'expired']);

    $this->actingAs($this->owner)
        ->get(route('businesses.categories', $this->business))
        ->assertOk()
        ->assertDontSee('Add category')
        ->assertDontSee('aria-label="Rename', escape: false)
        ->assertDontSee('aria-label="Delete', escape: false);
});

it('is for the owner and the accountant, with a sidebar link', function (BusinessRole $role, int $status) {
    $member = User::factory()->create();
    $this->business->users()->attach($member, ['role' => $role]);

    $this->actingAs($member)->get(route('businesses.categories', $this->business))->assertStatus($status);

    $overview = $this->actingAs($member)->get(route('businesses.overview', $this->business));
    $status === 200
        ? $overview->assertSee(route('businesses.categories', $this->business), escape: false)
        : $overview->assertDontSee(route('businesses.categories', $this->business), escape: false);
})->with([
    'owner' => [BusinessRole::Owner, 200],
    'accountant' => [BusinessRole::Accountant, 200],
    'staff' => [BusinessRole::Staff, 403],
]);

it('doesn’t open to outsiders', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('businesses.categories', $this->business))
        ->assertNotFound();
});
