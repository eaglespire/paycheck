<?php

use App\Enums\BusinessRole;
use App\Enums\UploadStatus;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\Upload;
use App\Models\User;
use App\Services\Statements\ReadStatement;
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
            ->assertSeeInOrder(['Money in', '₦50,000.00', 'Money out', '₦20,000.00', 'Closing balance', '₦130,000.00'])
            ->assertSeeInOrder(['TRF FROM ADA OKAFOR', 'Ref: REF001', '₦150,000.00', 'POS PURCHASE SHOPRITE'])
            ->assertSee('Delete');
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
            ->assertSee('The balance here doesn’t follow from the row before');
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
