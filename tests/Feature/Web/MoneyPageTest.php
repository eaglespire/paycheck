<?php

use App\Enums\BusinessRole;
use App\Enums\UploadStatus;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\Upload;
use App\Models\User;
use App\Services\Categories\SeedDefaultCategories;
use Carbon\CarbonImmutable;
use Illuminate\Support\Js;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-07-15 10:00', 'Africa/Lagos'));

    $this->owner = User::factory()->create();
    $this->business = Business::factory()->withMember($this->owner)->create();
    Subscription::factory()->for($this->business)->create();
    app(SeedDefaultCategories::class)->handle($this->business);
    $this->account = BankAccount::factory()->for($this->business)->atBank(Bank::factory()->slug('guaranty-trust-bank', 'Guaranty Trust Bank')->create())->create(['account_number' => '0123456789']);
});

it('is open to the owner and the accountant, with a sidebar link', function (BusinessRole $role) {
    $member = User::factory()->create();
    $this->business->users()->attach($member, ['role' => $role]);

    $this->actingAs($member)
        ->get(route('businesses.money', $this->business))
        ->assertOk()
        ->assertSee('href="'.route('businesses.money', $this->business).'"', escape: false);
})->with([BusinessRole::Owner, BusinessRole::Accountant]);

it('is closed to staff and hidden from outsiders', function () {
    $staff = User::factory()->create();
    $this->business->users()->attach($staff, ['role' => BusinessRole::Staff]);

    $this->actingAs($staff)->get(route('businesses.money', $this->business))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('businesses.money', $this->business))->assertNotFound();
});

it('shows turnover, the months each account has statements for, and links to fill the gaps', function () {
    $statement = Upload::factory()->for($this->business)->create(['bank_account_id' => $this->account->id, 'status' => UploadStatus::Completed, 'period_start' => '2026-01-01', 'period_end' => '2026-05-31']);
    Transaction::factory()->for($this->account)->for($statement)->create([
        'amount_kobo' => 4_250_000_00,
        'transacted_on' => '2026-03-09',
        'category_id' => $this->business->categories()->where('name', 'Sales')->value('id'),
    ]);
    Transaction::factory()->for($this->account)->for($statement)->create(['amount_kobo' => 150_000_00, 'transacted_on' => '2026-03-10']);
    $this->business->subscription->update(['status' => 'expired']);

    $this->actingAs($this->owner)
        ->get(route('businesses.money', $this->business))
        ->assertOk()
        ->assertSee('₦4,250,000.00')
        ->assertSee('₦150,000.00 of money in isn’t categorised yet.', escape: false)
        ->assertSee('1 month is missing or only partly covered across 1 account.', escape: false)
        ->assertSee('GTBank ··6789, March 2026: covered. Open the statement.', escape: false)
        ->assertSee(route('businesses.statements.show', [$this->business, $statement]), escape: false)
        ->assertSee('GTBank ··6789, June 2026: no statement. Upload it.', escape: false)
        ->assertSee(e(route('businesses.statements', [$this->business, 'upload' => 1, 'account' => $this->account->ulid])), escape: false);
});

it('offers earlier financial years once there are rows in them', function () {
    Transaction::factory()->for($this->account)->create(['transacted_on' => '2025-11-03']);

    $this->actingAs($this->owner)
        ->get(route('businesses.money', [$this->business, 'year' => 2025]))
        ->assertOk()
        ->assertSee('Jan 2025 – Dec 2025')
        ->assertSee(e(route('businesses.money', [$this->business, 'year' => 2026])), escape: false);
});

it('opens the upload with the missing month’s account chosen', function () {
    $other = BankAccount::factory()->for($this->business)->create();

    $this->actingAs($this->owner)
        ->get(route('businesses.statements', [$this->business, 'upload' => 1, 'account' => $other->ulid]))
        ->assertSee('bank_account: '.Js::from($other->ulid)->toHtml(), escape: false);
});

it('downloads the year-end pack, even on a read-only business', function () {
    $accountant = User::factory()->create();
    $this->business->users()->attach($accountant, ['role' => BusinessRole::Accountant]);
    Upload::factory()->for($this->business)->create(['bank_account_id' => $this->account->id, 'status' => UploadStatus::Completed, 'period_start' => '2026-01-01', 'period_end' => '2026-01-31']);
    $this->business->subscription->update(['status' => 'expired']);

    $this->actingAs($accountant)
        ->get(route('businesses.money', $this->business))
        ->assertSee(e(route('businesses.money.export', [$this->business, 'year' => 2026])), escape: false);

    $this->actingAs($accountant)
        ->get(route('businesses.money.export', [$this->business, 'year' => 2026]))
        ->assertOk()
        ->assertDownload($this->business->name.' - year-end pack - Jan 2026 to Dec 2026.xlsx');
});

it('keeps the year-end pack from staff', function () {
    $staff = User::factory()->create();
    $this->business->users()->attach($staff, ['role' => BusinessRole::Staff]);

    $this->actingAs($staff)->get(route('businesses.money.export', $this->business))->assertForbidden();
});
