<?php

use App\Enums\AuditEvent;
use App\Enums\BusinessRole;
use App\Enums\CategorySource;
use App\Enums\TransactionDirection;
use App\Enums\TransactionSource;
use App\Enums\UploadStatus;
use App\Models\AuditLog;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Category;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\Upload;
use App\Models\User;
use App\Services\Categories\SeedDefaultCategories;
use App\Services\Statements\RecheckStatement;

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'Bola Ade']);
    $this->business = Business::factory()->withMember($this->owner)->create();
    Subscription::factory()->for($this->business)->create();
    app(SeedDefaultCategories::class)->handle($this->business);
    $this->account = BankAccount::factory()->for($this->business)->create();

    // Opening ₦1,000 + ₦500 in − ₦200 out = ₦1,300, but the second row was misread as ₦300 out.
    $this->statement = Upload::factory()->for($this->business)->create([
        'bank_account_id' => $this->account->id,
        'status' => UploadStatus::NeedsReview,
        'processed_at' => now(),
        'period_start' => '2026-11-01',
        'period_end' => '2026-11-30',
        'opening_balance_kobo' => 100_000,
        'closing_balance_kobo' => 130_000,
        'reading_summary' => ['account_matches' => true, 'skipped_duplicates' => 0],
    ]);
    $this->row = fn (array $attributes = []) => Transaction::factory()->for($this->account)->create([
        'upload_id' => $this->statement->id,
        ...$attributes,
    ]);
    $this->sale = ($this->row)(['narration' => 'TRF FROM ADA OKAFOR', 'direction' => TransactionDirection::Credit, 'amount_kobo' => 50_000, 'balance_after_kobo' => 150_000, 'transacted_on' => '2026-11-03']);
    $this->misread = ($this->row)(['narration' => 'POS PURCHASE SHOPRITE', 'direction' => TransactionDirection::Debit, 'amount_kobo' => 30_000, 'balance_after_kobo' => 130_000, 'transacted_on' => '2026-11-10']);

    $this->category = fn (string $name): Category => $this->business->categories()->where('name', $name)->sole();
    $this->as = fn (BusinessRole $role): User => tap(User::factory()->create(), fn (User $user) => $this->business->users()->attach($user, ['role' => $role]));
});

describe('categorising a row', function () {
    it('files the row under the category a person chose', function () {
        $this->actingAs($this->owner)
            ->putJson(route('api.v1.businesses.transactions.category', [$this->business, $this->sale]), ['category' => ($this->category)('Sales')->ulid])
            ->assertOk()
            ->assertJsonPath('data.category.name', 'Sales')
            ->assertJsonPath('data.category_source', 'manual')
            ->assertJsonMissingPath('meta.similar');
    });

    it('takes the row out of its category', function () {
        $this->sale->forceFill(['category_id' => ($this->category)('Sales')->id, 'category_source' => CategorySource::Manual])->save();

        $this->actingAs($this->owner)
            ->putJson(route('api.v1.businesses.transactions.category', [$this->business, $this->sale]), ['category' => null])
            ->assertOk()
            ->assertJsonPath('data.category', null);

        expect($this->sale->refresh()->category_source)->toBeNull();
    });

    it('offers to file the rows that look like it', function () {
        ($this->row)(['narration' => 'TRF FROM ADA OKAFOR 0812345', 'direction' => TransactionDirection::Credit]);
        ($this->row)(['narration' => 'NIP/TRF FROM ADA OKAFOR', 'direction' => TransactionDirection::Credit]);
        ($this->row)(['narration' => 'TRF FROM ADA OKAFOR', 'direction' => TransactionDirection::Credit, 'category_id' => ($this->category)('Other income')->id, 'category_source' => CategorySource::Manual]);
        ($this->row)(['narration' => 'TRF FROM ADA OKAFOR', 'direction' => TransactionDirection::Debit]);

        $this->actingAs($this->owner)
            ->putJson(route('api.v1.businesses.transactions.category', [$this->business, $this->sale]), ['category' => ($this->category)('Sales')->ulid])
            ->assertJsonPath('meta.similar', ['phrase' => 'TRF FROM ADA OKAFOR', 'direction' => 'credit', 'count' => 2]);
    });

    it('refuses a category that doesn’t fit the row, or isn’t the business’s', function (Category $category, string $message) {
        $this->actingAs($this->owner)
            ->putJson(route('api.v1.businesses.transactions.category', [$this->business, $this->sale]), ['category' => $category->ulid])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category' => $message]);
    })->with([
        'an expense for money in' => [fn () => ($this->category)('Rent'), '“Rent” is an expense category, so it’s only for money out.'],
        'another business’s' => [fn () => Category::factory()->income()->create(), 'Choose one of this business’s categories.'],
        'archived' => [fn () => tap(($this->category)('Other income'))->update(['archived_at' => now()]), 'Choose one of this business’s categories.'],
    ]);

    it('files several rows at once', function () {
        $more = ($this->row)(['direction' => TransactionDirection::Credit]);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.transactions.categorise', $this->business), [
                'transactions' => [$this->sale->ulid, $more->ulid],
                'category' => ($this->category)('Sales')->ulid,
            ])
            ->assertOk()
            ->assertJsonPath('data.categorised', 2);

        expect($more->refresh()->category->name)->toBe('Sales')
            ->and($more->category_source)->toBe(CategorySource::Manual);
    });

    it('won’t file several rows if one doesn’t fit', function () {
        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.transactions.categorise', $this->business), [
                'transactions' => [$this->sale->ulid, $this->misread->ulid],
                'category' => ($this->category)('Sales')->ulid,
            ])
            ->assertJsonValidationErrors(['category' => '“Sales” is an income category, so it’s only for money in.']);

        expect($this->sale->refresh()->category_id)->toBeNull();
    });

    it('won’t file another business’s rows', function () {
        $theirs = Transaction::factory()->credit()->create();

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.transactions.categorise', $this->business), [
                'transactions' => [$this->sale->ulid, $theirs->ulid],
                'category' => ($this->category)('Sales')->ulid,
            ])
            ->assertJsonValidationErrors('transactions');

        expect($theirs->refresh()->category_id)->toBeNull();
    });
});

describe('correcting rows', function () {
    it('saves the correction, logs it and checks the statement again', function () {
        $this->actingAs($this->owner)
            ->patchJson(route('api.v1.businesses.transactions.update', [$this->business, $this->misread]), ['amount' => '200.00'])
            ->assertOk()
            ->assertJsonPath('data.amount_kobo', 20_000)
            ->assertJsonPath('data.corrected', true);

        $log = AuditLog::where('event', AuditEvent::TransactionCorrected)->sole();

        expect($this->statement->refresh()->status)->toBe(UploadStatus::Completed)
            ->and($this->statement->summary('balance_check.result'))->toBe('passed')
            ->and($log->properties['changes'])->toEqual(['amount_kobo' => ['from' => 30_000, 'to' => 20_000]])
            ->and($log->description())->toContain('Bola Ade corrected a row from 10 Nov 2026');
    });

    it('takes off a category that no longer fits when money in becomes money out', function () {
        $this->sale->forceFill(['category_id' => ($this->category)('Sales')->id, 'category_source' => CategorySource::Manual])->save();

        $this->actingAs($this->owner)
            ->patchJson(route('api.v1.businesses.transactions.update', [$this->business, $this->sale]), ['direction' => 'debit'])
            ->assertOk()
            ->assertJsonPath('data.category', null);
    });

    it('records nothing when nothing changed', function () {
        $this->actingAs($this->owner)
            ->patchJson(route('api.v1.businesses.transactions.update', [$this->business, $this->misread]), ['amount' => '300', 'narration' => 'POS PURCHASE SHOPRITE'])
            ->assertOk()
            ->assertJsonPath('data.corrected', false);

        expect(AuditLog::where('event', AuditEvent::TransactionCorrected)->exists())->toBeFalse();
    });

    it('explains amounts and dates it can’t use', function (array $details, string $field, string $message) {
        $this->actingAs($this->owner)
            ->patchJson(route('api.v1.businesses.transactions.update', [$this->business, $this->misread]), $details)
            ->assertJsonValidationErrors([$field => $message]);
    })->with([
        'not an amount' => [['amount' => 'two hundred'], 'amount', 'Enter an amount like 12,500.00.'],
        'zero' => [['amount' => '0'], 'amount', 'Enter an amount above zero.'],
        'in the future' => [['date' => now()->addWeek()->toDateString()], 'date', 'The date can’t be in the future.'],
    ]);

    it('adds a row the AI missed', function () {
        $this->misread->update(['amount_kobo' => 20_000, 'balance_after_kobo' => 130_000]);

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.statements.transactions.store', [$this->business, $this->statement]), [
                'date' => '2026-11-20',
                'narration' => 'SMS ALERT CHARGES',
                'direction' => 'debit',
                'amount' => '₦50',
                'balance' => '1,299.50',
            ])
            ->assertCreated()
            ->assertJsonPath('data.source', 'manual')
            ->assertJsonPath('data.category.name', 'Bank charges');

        // The closing balance is ₦1,300, so the new row makes the totals disagree.
        expect($this->statement->refresh()->status)->toBe(UploadStatus::NeedsReview)
            ->and(Transaction::where('source', TransactionSource::Manual)->sole()->amount_kobo)->toBe(5_000)
            ->and(AuditLog::where('event', AuditEvent::TransactionAdded)->exists())->toBeTrue();
    });

    it('deletes a row that isn’t really on the statement', function () {
        $this->misread->update(['amount_kobo' => 20_000]);
        $double = ($this->row)(['direction' => TransactionDirection::Debit, 'amount_kobo' => 20_000, 'balance_after_kobo' => 110_000, 'transacted_on' => '2026-11-11']);
        app(RecheckStatement::class)->handle($this->statement);
        expect($this->statement->refresh()->status)->toBe(UploadStatus::NeedsReview);

        $this->actingAs($this->owner)
            ->deleteJson(route('api.v1.businesses.transactions.destroy', [$this->business, $double]))
            ->assertNoContent();

        expect($double->refresh()->trashed())->toBeTrue()
            ->and($this->statement->refresh()->status)->toBe(UploadStatus::Completed)
            ->and(AuditLog::where('event', AuditEvent::TransactionDeleted)->exists())->toBeTrue();
    });

    it('waits while the statement is being read again', function () {
        $this->statement->update(['status' => UploadStatus::Processing]);

        $this->actingAs($this->owner)
            ->patchJson(route('api.v1.businesses.transactions.update', [$this->business, $this->misread]), ['amount' => '200'])
            ->assertConflict();

        $this->actingAs($this->owner)
            ->postJson(route('api.v1.businesses.statements.transactions.store', [$this->business, $this->statement]), [
                'date' => '2026-11-20', 'narration' => 'X', 'direction' => 'debit', 'amount' => '50',
            ])
            ->assertConflict();
    });
});

describe('who can change rows', function () {
    it('lets the accountant categorise and correct rows', function () {
        $accountant = ($this->as)(BusinessRole::Accountant);

        $this->actingAs($accountant)
            ->putJson(route('api.v1.businesses.transactions.category', [$this->business, $this->sale]), ['category' => ($this->category)('Sales')->ulid])
            ->assertOk();
        $this->actingAs($accountant)
            ->patchJson(route('api.v1.businesses.transactions.update', [$this->business, $this->misread]), ['amount' => '200'])
            ->assertOk();
    });

    it('keeps staff out', function () {
        $staff = ($this->as)(BusinessRole::Staff);

        $this->actingAs($staff)
            ->putJson(route('api.v1.businesses.transactions.category', [$this->business, $this->sale]), ['category' => ($this->category)('Sales')->ulid])
            ->assertForbidden();
        $this->actingAs($staff)
            ->deleteJson(route('api.v1.businesses.transactions.destroy', [$this->business, $this->sale]))
            ->assertForbidden();
    });

    it('hides the rows from outsiders', function () {
        $this->actingAs(User::factory()->create())
            ->patchJson(route('api.v1.businesses.transactions.update', [$this->business, $this->misread]), ['amount' => '200'])
            ->assertNotFound();
    });

    it('doesn’t find another business’s row through this business', function () {
        $theirs = Transaction::factory()->create();

        $this->actingAs($this->owner)
            ->deleteJson(route('api.v1.businesses.transactions.destroy', [$this->business, $theirs]))
            ->assertNotFound();
    });

    it('makes the business read-only when its plan has ended', function () {
        $this->business->subscription->update(['status' => 'expired']);

        $this->actingAs($this->owner)
            ->patchJson(route('api.v1.businesses.transactions.update', [$this->business, $this->misread]), ['amount' => '200'])
            ->assertPaymentRequired();
    });
});
