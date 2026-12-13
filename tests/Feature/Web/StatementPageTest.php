<?php

use App\Enums\BusinessRole;
use App\Enums\TransactionDirection;
use App\Enums\UploadStatus;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\Upload;
use App\Models\User;
use App\Services\Categories\SeedDefaultCategories;
use App\Services\Statements\ReadStatement;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Js;
use Tests\Fakes\FakeStatementReader;

beforeEach(function () {
    Storage::fake('local');

    $this->owner = User::factory()->create();
    $this->business = Business::factory()->withMember($this->owner)->create();
    Subscription::factory()->for($this->business)->create();
    $this->gtbank = Bank::factory()->slug('guaranty-trust-bank', 'Guaranty Trust Bank')->create();

    $this->readStatement = function (array $answer = []): Upload {
        $account = $this->business->bankAccounts()->first() ?? BankAccount::factory()->for($this->business)->atBank($this->gtbank)->create(['account_number' => '0123456789']);
        $upload = Upload::factory()->for($this->business)->create(['bank_account_id' => $account->id, 'path' => 'statements/a.pdf', 'original_name' => 'nov.pdf']);
        Storage::disk('local')->put('statements/a.pdf', '%PDF-1.4');
        $this->statementReader->answer(FakeStatementReader::statement($answer));
        app(ReadStatement::class)->handle($upload);

        return $upload->fresh();
    };
});

describe('who can see it', function () {
    it('is open to the owner and the accountant, with a sidebar link', function (BusinessRole $role) {
        $member = User::factory()->create();
        $this->business->users()->attach($member, ['role' => $role]);

        $this->actingAs($member)
            ->get(route('businesses.statements', $this->business))
            ->assertOk()
            ->assertSee('href="'.route('businesses.statements', $this->business).'"', escape: false);
    })->with([BusinessRole::Owner, BusinessRole::Accountant]);

    it('is closed to staff, whose sidebar keeps "Soon"', function () {
        $staff = User::factory()->create();
        $this->business->users()->attach($staff, ['role' => BusinessRole::Staff]);

        $this->actingAs($staff)->get(route('businesses.statements', $this->business))->assertForbidden();
        $this->actingAs($staff)
            ->get(route('businesses.overview', $this->business))
            ->assertDontSee(route('businesses.statements', $this->business));
    });
});

describe('the list', function () {
    it('asks for a bank account first', function () {
        $this->actingAs($this->owner)
            ->get(route('businesses.statements', $this->business))
            ->assertSee('Add a bank account first')
            ->assertSee(route('businesses.bank-accounts', [$this->business, 'add' => 1]), escape: false);
    });

    it('offers the first upload, with the allowance', function () {
        $account = BankAccount::factory()->for($this->business)->atBank($this->gtbank)->create();

        $this->actingAs($this->owner)
            ->get(route('businesses.statements', $this->business))
            ->assertSee('Upload your first statement')
            ->assertSee('0 of 5 uploads used this month')
            ->assertSee(Js::from(route('api.v1.businesses.statements.store', $this->business))->toHtml(), escape: false)
            ->assertSee(Js::from($account->ulid)->toHtml(), escape: false);
    });

    it('hides uploading on a read-only business', function () {
        BankAccount::factory()->for($this->business)->atBank($this->gtbank)->create();
        $this->business->subscription->update(['status' => 'expired']);

        $this->actingAs($this->owner)
            ->get(route('businesses.statements', $this->business))
            ->assertSee('Uploading statements needs an active plan.')
            ->assertDontSee('Upload your first statement');
    });

    it('shows how each statement went, and watches the ones being read', function () {
        $done = ($this->readStatement)();
        $reading = Upload::factory()->for($this->business)->create(['bank_account_id' => $done->bank_account_id]);
        Upload::factory()->for($this->business)->failed()->create(['bank_account_id' => $done->bank_account_id]);

        $this->actingAs($this->owner)
            ->get(route('businesses.statements', $this->business))
            ->assertSeeInOrder(['Couldn’t read', 'Reading…', 'Balances add up'])
            ->assertSee('1 Nov 2026 – 30 Nov 2026')
            ->assertSee('statementWatcher')
            ->assertSee(Js::from([route('api.v1.businesses.statements.show', [$this->business, $reading])])->toHtml(), escape: false)
            ->assertDontSee(Js::from([route('api.v1.businesses.statements.show', [$this->business, $done])])->toHtml(), escape: false);
    });
});

describe('one statement', function () {
    it('shows the rows and that the balances add up', function () {
        $upload = ($this->readStatement)();

        $this->actingAs($this->owner)
            ->get(route('businesses.statements.show', [$this->business, $upload]))
            ->assertOk()
            ->assertSee('Statement for 1 Nov 2026 – 30 Nov 2026')
            ->assertSee('Balances add up')
            ->assertSeeInOrder(['Closing balance', '₦130,000.00', 'Money in', '₦50,000.00', 'Money out', '₦20,000.00'])
            ->assertViewHas('balances', [10_000_000, 15_000_000, 13_000_000])
            ->assertViewHas('rows', fn (array $rows): bool => array_map(fn (array $row): array => Arr::only($row, ['narration', 'reference', 'direction', 'amount', 'balanceLabel', 'flagged']), $rows) === [
                ['narration' => 'TRF FROM ADA OKAFOR', 'reference' => 'REF001', 'direction' => 'credit', 'amount' => '50000.00', 'balanceLabel' => '₦150,000.00', 'flagged' => false],
                ['narration' => 'POS PURCHASE SHOPRITE', 'reference' => null, 'direction' => 'debit', 'amount' => '20000.00', 'balanceLabel' => '₦130,000.00', 'flagged' => false],
            ])
            ->assertSee('Delete');
    });

    it('offers the business’s active categories and the controls to correct rows', function () {
        app(SeedDefaultCategories::class)->handle($this->business);
        $upload = ($this->readStatement)();
        $this->business->categories()->where('name', 'Rent')->update(['archived_at' => now()]);

        $this->actingAs($this->owner)
            ->get(route('businesses.statements.show', [$this->business, $upload]))
            ->assertViewHas('categories', fn ($categories): bool => $categories->contains('name', 'Sales') && ! $categories->contains('name', 'Rent'))
            ->assertViewHas('categorised', 0)
            ->assertSee('statementRows')
            ->assertSee('Add a missing row')
            ->assertSee(route('businesses.categories', $this->business), escape: false);
    });

    it('shows the AI’s suggestions that still fit, and the button to ask for more', function () {
        app(SeedDefaultCategories::class)->handle($this->business);
        $upload = ($this->readStatement)();
        $sales = $this->business->categories()->where('name', 'Sales')->sole();
        $upload->transactions()->update(['suggested_category_id' => $sales->id]);

        $this->actingAs($this->owner)
            ->get(route('businesses.statements.show', [$this->business, $upload]))
            ->assertViewHas('rows', fn (array $rows): bool => array_column($rows, 'suggested') === [$sales->ulid, null])
            ->assertSee('Suggest categories');

        $this->categorySuggester->switchedOn = false;

        $this->actingAs($this->owner)
            ->get(route('businesses.statements.show', [$this->business, $upload]))
            ->assertDontSee('Suggest categories');
    });

    it('links a paired row to its other half, and offers the possible halves of the rest', function () {
        app(SeedDefaultCategories::class)->handle($this->business);
        BankAccount::factory()->for($this->business)->atBank($this->gtbank)->create(['account_number' => '0123456789']);
        $savings = BankAccount::factory()->for($this->business)->create();
        $kuda = BankAccount::factory()->for($this->business)->create();
        $savingsUpload = Upload::factory()->for($this->business)->create(['bank_account_id' => $savings->id]);
        $sent = Transaction::factory()->for($savings)->for($savingsUpload)->create(['direction' => TransactionDirection::Debit, 'amount_kobo' => 5_000_000, 'transacted_on' => '2026-11-03']);
        $toSavings = Transaction::factory()->for($savings)->create(['direction' => TransactionDirection::Credit, 'amount_kobo' => 2_000_000, 'transacted_on' => '2026-11-10']);
        $toKuda = Transaction::factory()->for($kuda)->create(['direction' => TransactionDirection::Credit, 'amount_kobo' => 2_000_000, 'transacted_on' => '2026-11-10']);

        $upload = ($this->readStatement)();

        $this->actingAs($this->owner)
            ->get(route('businesses.statements.show', [$this->business, $upload]))
            ->assertViewHas('transfersMatched', 1)
            ->assertViewHas('rows', fn (array $rows): bool => array_column($rows, 'transfer') === [
                ['account' => $savings->auditLabel(), 'dateLabel' => '3 Nov 2026', 'url' => route('businesses.statements.show', [$this->business, $savingsUpload]).'#row-'.$sent->ulid],
                null,
            ] && array_column($rows, 'possibleTransfers') === [
                [],
                [
                    ['id' => $toSavings->ulid, 'account' => $savings->auditLabel(), 'dateLabel' => '10 Nov 2026'],
                    ['id' => $toKuda->ulid, 'account' => $kuda->auditLabel(), 'dateLabel' => '10 Nov 2026'],
                ],
            ])
            ->assertSee('1 transfer between your accounts');
    });

    it('hides correcting on a read-only business', function () {
        $upload = ($this->readStatement)();
        $this->business->subscription->update(['status' => 'expired']);

        $this->actingAs($this->owner)
            ->get(route('businesses.statements.show', [$this->business, $upload]))
            ->assertOk()
            ->assertDontSee('Add a missing row')
            ->assertDontSee('Save correction');
    });

    it('says what needs checking and marks the row', function () {
        $upload = ($this->readStatement)([
            'account_number' => '9999999999',
            'closing_balance' => '131000.00',
            'transactions' => [
                ['date' => '2026-11-03', 'value_date' => null, 'description' => 'TRF FROM ADA', 'reference' => null, 'money_in' => '50000.00', 'money_out' => null, 'balance' => '151000.00'],
                ['date' => '2026-11-10', 'value_date' => null, 'description' => 'POS', 'reference' => null, 'money_in' => null, 'money_out' => '20000.00', 'balance' => '131000.00'],
            ],
        ]);

        expect($upload->status)->toBe(UploadStatus::NeedsReview);

        $this->actingAs($this->owner)
            ->get(route('businesses.statements.show', [$this->business, $upload]))
            ->assertSee('Check this statement against your PDF')
            ->assertSee('The account number on the statement (9999999999) doesn’t match '.$upload->bankAccount->auditLabel().'.')
            ->assertSee('comes to ₦130,000.00, but the statement’s closing balance is ₦131,000.00.')
            ->assertSee('On 1 row, the balance doesn’t follow from the row before.')
            ->assertViewHas('rows', fn (array $rows): bool => array_column($rows, 'flagged') === [true, false]);
    });

    it('waits while the statement is read', function () {
        $upload = Upload::factory()->for($this->business)->create();

        $this->actingAs($this->owner)
            ->get(route('businesses.statements.show', [$this->business, $upload]))
            ->assertSee('Reading your statement…')
            ->assertSee('statementWatcher')
            ->assertDontSee('Delete');
    });

    it('explains why a statement couldn’t be read', function () {
        $upload = Upload::factory()->for($this->business)->failed()->create();

        $this->actingAs($this->owner)
            ->get(route('businesses.statements.show', [$this->business, $upload]))
            ->assertSee('We couldn’t read this statement')
            ->assertSee('The file is not a bank statement.')
            ->assertSee('It doesn’t count toward your monthly uploads.');
    });

    it('doesn’t let the accountant delete', function () {
        $accountant = User::factory()->create();
        $this->business->users()->attach($accountant, ['role' => BusinessRole::Accountant]);
        $upload = ($this->readStatement)();

        $this->actingAs($accountant)
            ->get(route('businesses.statements.show', [$this->business, $upload]))
            ->assertOk()
            ->assertDontSee(Js::from(route('api.v1.businesses.statements.destroy', [$this->business, $upload]))->toHtml(), escape: false);
    });

    it('doesn’t find another business’s statement', function () {
        $this->actingAs($this->owner)
            ->get(route('businesses.statements.show', [$this->business, Upload::factory()->create()]))
            ->assertNotFound();
    });
});
