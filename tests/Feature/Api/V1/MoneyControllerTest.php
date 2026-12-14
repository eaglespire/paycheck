<?php

use App\Enums\BusinessRole;
use App\Enums\UploadStatus;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Transaction;
use App\Models\Upload;
use App\Models\User;
use App\Services\Categories\SeedDefaultCategories;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-07-15 10:00', 'Africa/Lagos'));

    $this->owner = User::factory()->create();
    $this->business = Business::factory()->withMember($this->owner)->create();
    app(SeedDefaultCategories::class)->handle($this->business);
    $this->account = BankAccount::factory()->for($this->business)->create();
});

it('returns the financial year’s turnover, months and statement coverage', function () {
    $statement = Upload::factory()->for($this->business)->create(['bank_account_id' => $this->account->id, 'status' => UploadStatus::Completed, 'period_start' => '2026-01-01', 'period_end' => '2026-03-31']);
    Transaction::factory()->for($this->account)->create([
        'amount_kobo' => 85_000_000_00,
        'transacted_on' => '2026-02-11',
        'category_id' => $this->business->categories()->where('name', 'Sales')->value('id'),
    ]);

    $this->actingAs($this->owner)
        ->getJson(route('api.v1.businesses.money', $this->business))
        ->assertOk()
        ->assertJsonPath('data.year', 2026)
        ->assertJsonPath('data.starts_on', '2026-01-01')
        ->assertJsonPath('data.turnover_kobo', 85_000_000_00)
        ->assertJsonPath('data.threshold.near', true)
        ->assertJsonPath('data.projection.amount_kobo', intdiv(85_000_000_00, 3) * 12)
        ->assertJsonPath('data.months.1', [
            'month' => '2026-02',
            'status' => 'past',
            'income_kobo' => 85_000_000_00,
            'spending_kobo' => 0,
            'moved_between_accounts_kobo' => 0,
            'uncategorised_in_kobo' => 0,
        ])
        ->assertJsonPath('data.coverage.0.bank_account', $this->account->ulid)
        ->assertJsonPath('data.coverage.0.months.0.statement', $statement->ulid)
        ->assertJsonPath('data.coverage.0.months.3.status', 'missing');
});

it('leaves out the threshold for professional services firms', function () {
    $this->business->update(['is_professional_services' => true]);

    $this->actingAs($this->owner)
        ->getJson(route('api.v1.businesses.money', $this->business))
        ->assertJsonPath('data.threshold', null)
        ->assertJsonPath('data.projection', null);
});

it('is only for the owner and the accountant', function () {
    $staff = User::factory()->create();
    $this->business->users()->attach($staff, ['role' => BusinessRole::Staff]);

    $this->actingAs($staff)->getJson(route('api.v1.businesses.money', $this->business))->assertForbidden();
});

it('sends the year-end pack as an Excel file, only to the owner and the accountant', function () {
    $this->actingAs($this->owner)
        ->get(route('api.v1.businesses.money.export', [$this->business, 'year' => 2026]))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->assertDownload();

    $staff = User::factory()->create();
    $this->business->users()->attach($staff, ['role' => BusinessRole::Staff]);

    $this->actingAs($staff)->getJson(route('api.v1.businesses.money.export', $this->business))->assertForbidden();
});
