<?php

use App\Enums\BusinessRole;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Js;

it('shows the owner or the accountant the accounts with the controls to change them', function (BusinessRole $role) {
    $user = User::factory()->create();
    $business = Business::factory()->withMember($user, $role)->create();
    $gtbank = Bank::factory()->slug('guaranty-trust-bank', 'Guaranty Trust Bank')->create();
    $bankAccount = BankAccount::factory()->for($business)->atBank($gtbank)->create([
        'account_name' => 'Bakare Logistics Ltd',
        'account_number' => '0123456789',
    ]);

    $this->actingAs($user)
        ->get(route('businesses.bank-accounts', $business))
        ->assertOk()
        ->assertSee('Bakare Logistics Ltd')
        ->assertSee('GTBank')
        ->assertSee(asset('images/banks/guaranty-trust-bank.png'))
        ->assertSee('0123 456 789')
        ->assertSee('Add account')
        ->assertSee('Rename')
        ->assertSee(Js::from(route('api.v1.businesses.bank-accounts.update', [$business, $bankAccount]))->toHtml(), escape: false);
})->with([
    'owner' => BusinessRole::Owner,
    'accountant' => BusinessRole::Accountant,
]);

it('marks an account that holds dollars and falls back to initials for a bank without a logo', function () {
    $owner = User::factory()->create();
    $business = Business::factory()->withMember($owner)->create();
    BankAccount::factory()->for($business)
        ->atBank(Bank::factory()->slug('zenith-bank-usd', 'Zenith Bank USD')->usd()->create())
        ->create(['account_name' => 'Dollar Account']);
    BankAccount::factory()->for($business)
        ->atBank(Bank::factory()->slug('taj-bank', 'TAJ Bank')->create())
        ->create(['account_name' => 'Naira Account']);

    $this->actingAs($owner)
        ->get(route('businesses.bank-accounts', $business))
        ->assertOk()
        ->assertSee('Zenith Bank (USD)')
        ->assertSee(asset('images/banks/zenith-bank.png'))
        ->assertSee('USD')
        ->assertSee('TAJ Bank')
        ->assertDontSee('images/banks/taj-bank.png');
});

it('marks accounts whose name the bank confirmed', function () {
    $owner = User::factory()->create();
    $business = Business::factory()->withMember($owner)->create();
    $gtbank = Bank::factory()->slug('guaranty-trust-bank', 'Guaranty Trust Bank')->create();
    BankAccount::factory()->for($business)->atBank($gtbank)->nameVerified('BAKARE LOGISTICS LIMITED')->create(['account_name' => 'Bakare Logistics Ltd']);

    $this->actingAs($owner)
        ->get(route('businesses.bank-accounts', $business))
        ->assertOk()
        ->assertSee('Verified')
        ->assertSee('GTBank confirmed this account belongs to BAKARE LOGISTICS LIMITED.');
});

it('leaves unconfirmed accounts unmarked, and wires the add form to the name lookup', function () {
    $owner = User::factory()->create();
    $business = Business::factory()->withMember($owner)->create();
    BankAccount::factory()->for($business)->create(['account_name' => 'Bakare Logistics Ltd']);

    $this->actingAs($owner)
        ->get(route('businesses.bank-accounts', $business))
        ->assertOk()
        ->assertDontSee('confirmed this account belongs to')
        ->assertSee(Js::from(route('api.v1.businesses.bank-accounts.lookup', $business))->toHtml(), escape: false);
});

it('shows staff the accounts without any controls', function () {
    $staff = User::factory()->create();
    $business = Business::factory()->withMember($staff, BusinessRole::Staff)->create();
    BankAccount::factory()->for($business)->create(['account_name' => 'Bakare Logistics Ltd']);

    $this->actingAs($staff)
        ->get(route('businesses.bank-accounts', $business))
        ->assertOk()
        ->assertSee('Bakare Logistics Ltd')
        ->assertSee('Ask the owner or your accountant.')
        ->assertDontSee('Add account')
        ->assertDontSee('Rename');
});

it('does not list removed accounts or another business’s accounts', function () {
    $owner = User::factory()->create();
    $business = Business::factory()->withMember($owner)->create();
    BankAccount::factory()->for($business)->trashed()->create(['account_name' => 'Removed Account']);
    BankAccount::factory()->create(['account_name' => 'Someone Else Ltd']);

    $this->actingAs($owner)
        ->get(route('businesses.bank-accounts', $business))
        ->assertOk()
        ->assertSee('Add your first account')
        ->assertDontSee('Removed Account')
        ->assertDontSee('Someone Else Ltd');
});

it('returns 404 to a user who does not belong to the business', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('businesses.bank-accounts', Business::factory()->create()))
        ->assertNotFound();
});

it('links to the bank accounts page from the sidebar', function () {
    $owner = User::factory()->create();
    $business = Business::factory()->withMember($owner)->create();

    $this->actingAs($owner)
        ->get(route('businesses.overview', $business))
        ->assertSee(route('businesses.bank-accounts', $business));
});

it('opens the add dialog straight away when linked with ?add=1', function () {
    $owner = User::factory()->create();
    $business = Business::factory()->withMember($owner)->create();

    $this->actingAs($owner)
        ->get(route('businesses.bank-accounts', [$business, 'add' => 1]))
        ->assertSee('adding: true', escape: false);

    $this->actingAs($owner)
        ->get(route('businesses.bank-accounts', $business))
        ->assertSee('adding: false', escape: false);
});

it('never opens the add dialog for staff', function () {
    $staff = User::factory()->create();
    $business = Business::factory()->withMember($staff, BusinessRole::Staff)->create();

    $this->actingAs($staff)
        ->get(route('businesses.bank-accounts', [$business, 'add' => 1]))
        ->assertSee('adding: false', escape: false)
        ->assertDontSee('Add a bank account');
});
