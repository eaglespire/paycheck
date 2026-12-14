<?php

use App\Enums\BusinessRole;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Categories\SeedDefaultCategories;
use Carbon\CarbonImmutable;

it('shows the business overview to a member', function () {
    $user = User::factory()->create();
    $business = Business::factory()->withMember($user, BusinessRole::Staff)->create(['name' => 'Bakare Logistics']);

    $this->actingAs($user)
        ->get(route('businesses.overview', $business))
        ->assertOk()
        ->assertSee('Bakare Logistics')
        ->assertSee('Staff');
});

it('returns 404 to a user who does not belong to the business', function () {
    $business = Business::factory()->withMember(User::factory()->create())->create();

    $this->actingAs(User::factory()->create())
        ->get(route('businesses.overview', $business))
        ->assertNotFound();
});

it('lists only the user’s own businesses in the switcher', function () {
    $user = User::factory()->create();
    $business = Business::factory()->withMember($user)->create(['name' => 'Alpha Stores']);
    Business::factory()->withMember($user, BusinessRole::Accountant)->create(['name' => 'Beta Foods']);
    Business::factory()->withMember(User::factory()->create())->create(['name' => 'Gamma Pharmacy']);

    $this->actingAs($user)
        ->get(route('businesses.overview', $business))
        ->assertOk()
        ->assertSee('Beta Foods')
        ->assertDontSee('Gamma Pharmacy');
});

it('shows the setup checklist to the owner', function () {
    $owner = User::factory()->create();
    $business = Business::factory()->withMember($owner)->create();

    $this->actingAs($owner)
        ->get(route('businesses.overview', $business))
        ->assertOk()
        ->assertSee('Get set up');
});

it('hides the setup checklist from staff and accountants', function (BusinessRole $role) {
    $user = User::factory()->create();
    $business = Business::factory()->withMember($user, $role)->create();

    $this->actingAs($user)
        ->get(route('businesses.overview', $business))
        ->assertOk()
        ->assertSee('Business details')
        ->assertDontSee('Get set up');
})->with([BusinessRole::Staff, BusinessRole::Accountant]);

it('greets the user for the time of day in Lagos', function (string $utcTime, string $greeting) {
    $this->travelTo(CarbonImmutable::parse("2026-12-07 {$utcTime}", 'UTC'));
    $user = User::factory()->create(['name' => 'Tunde Bakare']);
    $business = Business::factory()->withMember($user)->create();

    $this->actingAs($user)
        ->get(route('businesses.overview', $business))
        ->assertSee("{$greeting}, Tunde");
})->with([
    // Lagos is UTC+1.
    'morning' => ['07:30', 'Good morning'],
    'afternoon' => ['12:30', 'Good afternoon'],
    'evening' => ['17:30', 'Good evening'],
]);

it('shows turnover from the statements against the small-company threshold, with a link to the Money page', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 10:00', 'Africa/Lagos'));
    config(['tax.small_company.turnover_threshold_kobo' => 100_000_000_00]);
    $user = User::factory()->create();
    $business = Business::factory()->withMember($user)->create(['financial_year_start_month' => 4]);
    app(SeedDefaultCategories::class)->handle($business);
    Transaction::factory()->for(BankAccount::factory()->for($business))->create([
        'amount_kobo' => 2_500_000_00,
        'transacted_on' => '2026-05-04',
        'category_id' => $business->categories()->where('name', 'Sales')->value('id'),
    ]);

    $this->actingAs($user)
        ->get(route('businesses.overview', $business))
        ->assertSee('Apr 2026 – Mar 2027')
        ->assertSee('₦2,500,000.00')
        ->assertSee('of the ₦100,000,000 small-company threshold')
        ->assertSee(route('businesses.money', $business));
});

it('keeps turnover from staff, who can’t see statements', function () {
    $staff = User::factory()->create();
    $business = Business::factory()->withMember($staff, BusinessRole::Staff)->create();

    $this->actingAs($staff)
        ->get(route('businesses.overview', $business))
        ->assertOk()
        ->assertDontSee('Turnover this financial year')
        ->assertSee('Business details');
});

it('tells professional services firms they cannot claim the exemption', function () {
    $user = User::factory()->create();
    $business = Business::factory()->withMember($user)->create(['is_professional_services' => true]);

    $this->actingAs($user)
        ->get(route('businesses.overview', $business))
        ->assertSee('Professional services firms can’t claim the small-company exemption', escape: false)
        ->assertDontSee('small-company threshold');
});

it('shows the owner the team with pending invitations and an invite button', function () {
    $owner = User::factory()->create(['name' => 'Tunde Bakare']);
    $business = Business::factory()->withMember($owner)->create();
    $business->users()->attach(User::factory()->create(['name' => 'Amaka Obi']), ['role' => BusinessRole::Staff]);
    BusinessInvitation::factory()->for($business)->create();

    $this->actingAs($owner)
        ->get(route('businesses.overview', $business))
        ->assertSee('2 members')
        ->assertSee('1 invite pending')
        ->assertSee('Amaka Obi')
        ->assertSee('Invite teammate');
});

it('does not show staff the invite button or pending invitations', function () {
    $staff = User::factory()->create();
    $business = Business::factory()->withMember(User::factory()->create())->create();
    $business->users()->attach($staff, ['role' => BusinessRole::Staff]);
    BusinessInvitation::factory()->for($business)->create();

    $this->actingAs($staff)
        ->get(route('businesses.overview', $business))
        ->assertSee('2 members')
        ->assertDontSee('invite pending')
        ->assertDontSee('Invite teammate');
});

it('marks the invite step done once the owner has invited someone', function () {
    $owner = User::factory()->create();
    $business = Business::factory()->withMember($owner)->create();

    $this->actingAs($owner)->get(route('businesses.overview', $business))
        ->assertSee('Bring in staff to confirm payments, or your accountant.')
        ->assertSee('2/5');

    BusinessInvitation::factory()->for($business)->create();

    $this->actingAs($owner)->get(route('businesses.overview', $business))
        ->assertSee('Your team is on its way.')
        ->assertSee('3/5');
});

it('marks the bank account step done once the business has an account', function () {
    $owner = User::factory()->create();
    $business = Business::factory()->withMember($owner)->create();

    $this->actingAs($owner)->get(route('businesses.overview', $business))
        ->assertSee('The account your customers pay into.')
        ->assertSee('2/5');

    BankAccount::factory()->for($business)->create();

    $this->actingAs($owner)->get(route('businesses.overview', $business))
        ->assertSee('Your account is ready for statements.')
        ->assertSee('3/5');
});
