<?php

use App\Enums\AuditEvent;
use App\Enums\BusinessRole;
use App\Enums\CategorySource;
use App\Enums\TransactionDirection;
use App\Models\AuditLog;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\Upload;
use App\Models\User;
use App\Services\Categories\SeedDefaultCategories;
use App\Services\Transfers\MatchOwnTransfers;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->business = Business::factory()->withMember($this->owner)->create();
    Subscription::factory()->for($this->business)->create();
    app(SeedDefaultCategories::class)->handle($this->business);

    $this->gtbank = BankAccount::factory()->for($this->business)->create();
    $this->moniepoint = BankAccount::factory()->for($this->business)->create();
    $this->kuda = BankAccount::factory()->for($this->business)->create();

    $this->row = fn (BankAccount $account, TransactionDirection $direction, string $date = '2026-11-04', array $attributes = []): Transaction => Transaction::factory()->for($account)->create([
        'direction' => $direction,
        'amount_kobo' => 50_000_000,
        'transacted_on' => $date,
        ...$attributes,
    ]);

    // Two accounts each received ₦500,000 that day, so matching can't tell which one it went to.
    $this->out = ($this->row)($this->gtbank, TransactionDirection::Debit);
    $this->toMoniepoint = ($this->row)($this->moniepoint, TransactionDirection::Credit);
    $this->toKuda = ($this->row)($this->kuda, TransactionDirection::Credit);

    $this->confirm = fn (Transaction $row, Transaction $other, ?User $as = null) => $this->actingAs($as ?? $this->owner)
        ->postJson(route('api.v1.businesses.transactions.transfer.store', [$this->business, $row]), ['transaction' => $other->ulid]);
});

it('pairs a row with the other half a person picked, and logs it', function () {
    ($this->confirm)($this->out, $this->toKuda)
        ->assertOk()
        ->assertJsonPath('data.category.name', 'Between own accounts')
        ->assertJsonPath('data.category_source', 'matched')
        ->assertJsonPath('data.matched_transaction', $this->toKuda->ulid);

    $statement = Upload::factory()->for($this->business)->create(['bank_account_id' => $this->kuda->id]);
    $this->toKuda->update(['upload_id' => $statement->id]);
    $this->getJson(route('api.v1.businesses.statements.transactions', [$this->business, $statement]))
        ->assertJsonPath('data.0.matched_transaction', $this->out->ulid);

    expect($this->toKuda->fresh()->matched_transaction_id)->toBe($this->out->id)
        ->and($this->toMoniepoint->fresh()->matched_transaction_id)->toBeNull()
        ->and(AuditLog::where('event', AuditEvent::TransferMatched)->sole()->properties)->toMatchArray(['amount' => '₦500,000.00']);
});

it('refuses a row that can’t be the other half', function (Closure $other) {
    ($this->confirm)($this->out, $other->call($this))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('transaction');
})->with([
    'too many working days apart' => [fn () => ($this->row)($this->kuda, TransactionDirection::Credit, '2026-11-12')],
    'the same account' => [fn () => ($this->row)($this->gtbank, TransactionDirection::Credit)],
    'another business’s row' => [fn () => ($this->row)(BankAccount::factory()->create(), TransactionDirection::Credit)],
    'filed by a person' => [fn () => ($this->row)($this->kuda, TransactionDirection::Credit, '2026-11-04', ['category_source' => CategorySource::Manual])],
]);

it('refuses a row that’s already paired', function () {
    ($this->confirm)($this->out, $this->toKuda)->assertOk();

    ($this->confirm)($this->out, $this->toMoniepoint)->assertJsonValidationErrors('transaction');
});

it('unpairs both halves when a person says it isn’t a transfer, and logs it', function () {
    $in = ($this->row)($this->moniepoint, TransactionDirection::Credit, '2026-11-20');
    $out = ($this->row)($this->gtbank, TransactionDirection::Debit, '2026-11-20');
    app(MatchOwnTransfers::class)->handle($this->business, [$out]);

    $this->actingAs($this->owner)
        ->deleteJson(route('api.v1.businesses.transactions.transfer.destroy', [$this->business, $in]))
        ->assertOk()
        ->assertJsonPath('data.category', null)
        ->assertJsonPath('data.category_source', null);

    expect($out->fresh()->matched_transaction_id)->toBeNull()
        ->and($out->fresh()->category_id)->toBeNull()
        ->and(AuditLog::where('event', AuditEvent::TransferUnmatched)->count())->toBe(1);
});

it('says so when the row isn’t paired', function () {
    $this->actingAs($this->owner)
        ->deleteJson(route('api.v1.businesses.transactions.transfer.destroy', [$this->business, $this->out]))
        ->assertConflict();
});

it('unpairs both halves when either is filed under another category', function () {
    ($this->confirm)($this->out, $this->toKuda)->assertOk();
    $sales = $this->business->categories()->where('name', 'Sales')->sole();

    $this->actingAs($this->owner)
        ->putJson(route('api.v1.businesses.transactions.category', [$this->business, $this->toKuda]), ['category' => $sales->ulid])
        ->assertOk()
        ->assertJsonPath('data.category.name', 'Sales');

    expect($this->out->fresh())
        ->matched_transaction_id->toBeNull()
        ->category_id->toBeNull();
});

it('is only for the owner and the accountant', function () {
    $staff = User::factory()->create();
    $this->business->users()->attach($staff, ['role' => BusinessRole::Staff]);

    ($this->confirm)($this->out, $this->toKuda, $staff)->assertForbidden();
    $this->actingAs($staff)
        ->deleteJson(route('api.v1.businesses.transactions.transfer.destroy', [$this->business, $this->out]))
        ->assertForbidden();
});

it('needs an active plan', function () {
    $this->business->subscription->update(['status' => 'expired']);

    ($this->confirm)($this->out, $this->toKuda)->assertStatus(402);
});
