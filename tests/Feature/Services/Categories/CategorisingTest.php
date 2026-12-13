<?php

use App\Enums\CategorySource;
use App\Enums\TransactionDirection;
use App\Enums\UploadStatus;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\CategoryRule;
use App\Models\Transaction;
use App\Models\Upload;
use App\Services\Categories\CategoriseByRules;
use App\Services\Categories\DescriptionMatcher;
use App\Services\Categories\SeedDefaultCategories;
use App\Services\Statements\ReadStatement;
use App\Services\Statements\RecheckStatement;
use Illuminate\Support\Facades\Storage;
use Tests\Fakes\FakeStatementReader;

beforeEach(function () {
    $this->business = Business::factory()->create();
    app(SeedDefaultCategories::class)->handle($this->business);
    $this->account = BankAccount::factory()->for($this->business)->create();
    $this->category = fn (string $name) => $this->business->categories()->where('name', $name)->sole();
    $this->row = fn (string $narration, TransactionDirection $direction = TransactionDirection::Debit, array $attributes = []) => Transaction::factory()
        ->for($this->account)
        ->create(['narration' => $narration, 'direction' => $direction, ...$attributes]);
    $this->categorise = fn (Transaction ...$rows) => app(CategoriseByRules::class)->handle($this->business, $rows);
});

describe('matching descriptions', function () {
    it('matches whole words, ignoring case and punctuation', function (string $description, string $phrase, bool $matches) {
        expect(DescriptionMatcher::matches($description, DescriptionMatcher::normalise($phrase)))->toBe($matches);
    })->with([
        'words inside punctuation' => ['AIRTIME/MTN/08031234567', 'mtn', true],
        'several words in order' => ['NIP TRF TO Grace Ohwofasah - rent', 'grace ohwofasah', true],
        'part of a word' => ['MTNL PAYMENT', 'MTN', false],
        'words out of order' => ['OHWOFASAH GRACE', 'GRACE OHWOFASAH', false],
    ]);

    it('suggests the words that stay the same from payment to payment', function (string $description, ?string $phrase) {
        expect(DescriptionMatcher::suggestPhrase($description))->toBe($phrase);
    })->with([
        'drops numbers and dates' => ['NIP/TRF 05-AUG-2026 TO GRACE OHWOFASAH 2439548979', 'NIP TRF TO GRACE OHWOFASAH'],
        'keeps at most six words' => ['POS PURCHASE AT SHOPRITE LEKKI PHASE ONE LAGOS', 'POS PURCHASE AT SHOPRITE LEKKI PHASE'],
        'nothing useful left' => ['12345 / 06-09', null],
    ]);
});

describe('categorising by rules', function () {
    it('files obvious bank lines under the starter categories', function () {
        $charge = ($this->row)('SMS ALERT CHARGES FOR JULY');
        $levy = ($this->row)('Electronic Money Transfer Levy');
        $airtime = ($this->row)('AIRTIME/MTN/08031234567');
        $reversal = ($this->row)('REVERSAL: failed transfer', TransactionDirection::Credit);
        $sale = ($this->row)('TRF FROM CUSTOMER', TransactionDirection::Credit);

        expect(($this->categorise)($charge, $levy, $airtime, $reversal, $sale))->toBe(4)
            ->and($charge->refresh()->category->name)->toBe('Bank charges')
            ->and($charge->category_source)->toBe(CategorySource::BuiltIn)
            ->and($levy->refresh()->category->name)->toBe('Taxes & levies')
            ->and($airtime->refresh()->category->name)->toBe('Airtime & data')
            ->and($reversal->refresh()->category->name)->toBe('Reversals & refunds')
            ->and($sale->refresh()->category_id)->toBeNull();
    });

    it('uses the business’s own rules before the built-in ones, longest phrase first', function () {
        CategoryRule::factory()->for($this->business)->create(['category_id' => ($this->category)('Rent')->id, 'phrase' => 'MTN']);
        CategoryRule::factory()->for($this->business)->create(['category_id' => ($this->category)('Owner drawings')->id, 'phrase' => 'MTN TOWER']);

        $rent = ($this->row)('AIRTIME MTN');
        $drawings = ($this->row)('TRF MTN TOWER LEASE');
        ($this->categorise)($rent, $drawings);

        expect($rent->refresh()->category->name)->toBe('Rent')
            ->and($rent->category_source)->toBe(CategorySource::Rule)
            ->and($drawings->refresh()->category->name)->toBe('Owner drawings');
    });

    it('only applies a rule to money moving its way', function () {
        CategoryRule::factory()->for($this->business)->create(['category_id' => ($this->category)('Sales')->id, 'direction' => TransactionDirection::Credit, 'phrase' => 'JOHN']);

        $out = ($this->row)('TRF TO JOHN');
        ($this->categorise)($out);

        expect($out->refresh()->category_id)->toBeNull();
    });

    it('leaves rows that have a category alone', function () {
        $chosen = ($this->row)('SMS ALERT', TransactionDirection::Debit, ['category_id' => ($this->category)('Rent')->id, 'category_source' => CategorySource::Manual]);
        ($this->categorise)($chosen);

        expect($chosen->refresh()->category->name)->toBe('Rent');
    });

    it('skips built-in rules whose category was archived or renamed, and rules for archived categories', function () {
        ($this->category)('Bank charges')->update(['archived_at' => now()]);
        ($this->category)('Airtime & data')->update(['name' => 'Phone']);
        $archived = ($this->category)('Rent');
        CategoryRule::factory()->for($this->business)->create(['category_id' => $archived->id, 'phrase' => 'LANDLORD']);
        $archived->update(['archived_at' => now()]);

        $rows = [($this->row)('SMS ALERT'), ($this->row)('AIRTIME'), ($this->row)('TRF TO LANDLORD')];
        ($this->categorise)(...$rows);

        expect(collect($rows)->map(fn (Transaction $row) => $row->refresh()->category_id)->filter())->toBeEmpty();
    });

    it('categorises a statement’s rows as soon as it is read', function () {
        Storage::fake('local');
        Storage::disk('local')->put('statements/a.pdf', '%PDF-1.4');
        $upload = Upload::factory()->for($this->business)->create(['bank_account_id' => $this->account->id, 'path' => 'statements/a.pdf']);

        $this->statementReader->answer(FakeStatementReader::statement(['transactions' => [
            ['date' => '2026-03-02', 'value_date' => null, 'description' => 'SMS ALERT CHARGES', 'reference' => null, 'money_in' => null, 'money_out' => '50.00', 'balance' => '99950.00'],
        ], 'opening_balance' => '100000.00', 'closing_balance' => '99950.00']));

        app(ReadStatement::class)->handle($upload);

        expect($upload->transactions()->sole()->category->name)->toBe('Bank charges');
    });
});

describe('checking a statement again', function () {
    it('counts rows another statement already saved in the running balance', function () {
        $older = Upload::factory()->for($this->business)->completed()->create(['bank_account_id' => $this->account->id]);
        $upload = Upload::factory()->for($this->business)->create([
            'bank_account_id' => $this->account->id,
            'status' => UploadStatus::NeedsReview,
            'period_start' => '2026-03-01',
            'period_end' => '2026-03-31',
            'opening_balance_kobo' => 100_000,
            'closing_balance_kobo' => 70_000,
            'reading_summary' => ['skipped_duplicates' => 1, 'account_matches' => true],
        ]);
        ($this->row)('ALREADY SAVED', TransactionDirection::Debit, ['upload_id' => $older->id, 'transacted_on' => '2026-03-02', 'amount_kobo' => 10_000, 'balance_after_kobo' => 90_000]);
        ($this->row)('NEW ROW', TransactionDirection::Debit, ['upload_id' => $upload->id, 'transacted_on' => '2026-03-05', 'amount_kobo' => 20_000, 'balance_after_kobo' => 70_000]);
        ($this->row)('OUTSIDE THE DATES', TransactionDirection::Debit, ['upload_id' => $older->id, 'transacted_on' => '2026-02-20', 'amount_kobo' => 5_000, 'balance_after_kobo' => 1]);

        $check = app(RecheckStatement::class)->handle($upload);

        expect($check->passed())->toBeTrue()
            ->and($upload->refresh()->status)->toBe(UploadStatus::Completed)
            ->and($upload->summary('saved'))->toBe(1);
    });

    it('keeps a statement for review while the account number doesn’t match', function () {
        $upload = Upload::factory()->for($this->business)->create([
            'bank_account_id' => $this->account->id,
            'status' => UploadStatus::NeedsReview,
            'opening_balance_kobo' => 100_000,
            'closing_balance_kobo' => 90_000,
            'reading_summary' => ['account_matches' => false],
        ]);
        ($this->row)('ROW', TransactionDirection::Debit, ['upload_id' => $upload->id, 'amount_kobo' => 10_000, 'balance_after_kobo' => 90_000]);

        app(RecheckStatement::class)->handle($upload);

        expect($upload->refresh()->status)->toBe(UploadStatus::NeedsReview);
    });
});
