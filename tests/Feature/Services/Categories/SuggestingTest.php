<?php

use App\Enums\CategorySource;
use App\Enums\TransactionDirection;
use App\Enums\UploadStatus;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Transaction;
use App\Models\Upload;
use App\Models\User;
use App\Services\Categories\AcceptSuggestions;
use App\Services\Categories\RememberCategoryRule;
use App\Services\Categories\SeedDefaultCategories;
use App\Services\Categories\SetCategory;
use App\Services\Categories\SuggestCategories;
use App\Services\Statements\CorrectTransaction;
use App\Services\Statements\ReadStatement;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use Tests\Fakes\FakeStatementReader;

beforeEach(function () {
    $this->business = Business::factory()->create();
    app(SeedDefaultCategories::class)->handle($this->business);
    $this->account = BankAccount::factory()->for($this->business)->create();
    $this->upload = Upload::factory()->for($this->business)->create(['bank_account_id' => $this->account->id, 'status' => UploadStatus::Completed, 'processed_at' => now()]);
    $this->category = fn (string $name) => $this->business->categories()->where('name', $name)->sole();
    $this->row = fn (string $narration, TransactionDirection $direction = TransactionDirection::Debit, array $attributes = []) => Transaction::factory()
        ->for($this->account)
        ->create(['upload_id' => $this->upload->id, 'narration' => $narration, 'direction' => $direction, ...$attributes]);
    $this->suggest = fn () => app(SuggestCategories::class)->handle($this->business, $this->upload->transactions()->get());
});

describe('suggesting', function () {
    it('asks once per description and keeps suggestions that fit', function () {
        $sale = ($this->row)('NIP TRF FROM ADA OKAFOR', TransactionDirection::Credit, ['amount_kobo' => 2_500_000]);
        $repeat = ($this->row)('NIP/TRF FROM ADA OKAFOR', TransactionDirection::Credit);
        $diesel = ($this->row)('PAYMENT TO TOTAL FILLING STATION');
        $filed = ($this->row)('RENT DEC', TransactionDirection::Debit, ['category_id' => ($this->category)('Rent')->id, 'category_source' => CategorySource::Manual]);
        $this->categorySuggester->answers = ['NIP TRF FROM ADA OKAFOR' => 'Sales', 'PAYMENT TO TOTAL FILLING STATION' => 'Diesel & power'];

        expect(($this->suggest)())->toBe(3)
            ->and($this->categorySuggester->calls)->toHaveCount(1)
            ->and($this->categorySuggester->calls[0])->toEqual([
                ['description' => 'NIP TRF FROM ADA OKAFOR', 'direction' => TransactionDirection::Credit, 'amount_kobo' => 2_500_000],
                ['description' => 'PAYMENT TO TOTAL FILLING STATION', 'direction' => TransactionDirection::Debit, 'amount_kobo' => $diesel->amount_kobo],
            ])
            ->and($sale->refresh()->suggestedCategory->name)->toBe('Sales')
            ->and($repeat->refresh()->suggestedCategory->name)->toBe('Sales')
            ->and($diesel->refresh()->suggestedCategory->name)->toBe('Diesel & power')
            ->and($sale->category_id)->toBeNull()
            ->and($filed->refresh()->suggested_category_id)->toBeNull();
    });

    it('drops suggestions that don’t fit, are archived, or that the AI is no longer sure of', function () {
        $wrongWay = ($this->row)('TRF FROM BOLA', TransactionDirection::Credit);
        $archived = ($this->row)('SHOP RENT');
        $unsure = ($this->row)('MISC 0042', TransactionDirection::Debit, ['suggested_category_id' => ($this->category)('Other expenses')->id]);
        ($this->category)('Rent')->update(['archived_at' => now()]);
        $this->categorySuggester->answers = ['TRF FROM BOLA' => 'Rent', 'SHOP RENT' => 'Rent'];

        expect(($this->suggest)())->toBe(0)
            ->and($wrongWay->refresh()->suggested_category_id)->toBeNull()
            ->and($archived->refresh()->suggested_category_id)->toBeNull()
            ->and($unsure->refresh()->suggested_category_id)->toBeNull();
    });

    it('sends large statements in batches', function () {
        config(['statements.suggestions.batch_size' => 2]);
        foreach (['ONE', 'TWO', 'THREE'] as $description) {
            ($this->row)("PAYMENT {$description}");
        }

        ($this->suggest)();

        expect($this->categorySuggester->calls)->toHaveCount(2);
    });

    it('does nothing when suggestions are switched off', function () {
        ($this->row)('PAYMENT');
        $this->categorySuggester->switchedOn = false;

        expect(($this->suggest)())->toBe(0)
            ->and($this->categorySuggester->calls)->toBe([]);
    });
});

describe('while reading a statement', function () {
    beforeEach(function () {
        Storage::fake('local');
        Storage::disk('local')->put('statements/a.pdf', '%PDF-1.4');
        $this->account->update(['account_number' => '0123456789']);
        $this->reading = Upload::factory()->for($this->business)->create(['bank_account_id' => $this->account->id, 'path' => 'statements/a.pdf']);
    });

    it('suggests for the rows the rules didn’t file', function () {
        $this->statementReader->answer(FakeStatementReader::statement(['transactions' => [
            ['date' => '2026-11-03', 'value_date' => null, 'description' => 'TRF FROM ADA OKAFOR', 'reference' => null, 'money_in' => '50000.00', 'money_out' => null, 'balance' => '150000.00'],
            ['date' => '2026-11-10', 'value_date' => null, 'description' => 'SMS ALERT CHARGES', 'reference' => null, 'money_in' => null, 'money_out' => '20000.00', 'balance' => '130000.00'],
        ]]));
        $this->categorySuggester->answers = ['TRF FROM ADA OKAFOR' => 'Sales'];

        app(ReadStatement::class)->handle($this->reading);

        expect(array_column($this->categorySuggester->calls[0], 'description'))->toBe(['TRF FROM ADA OKAFOR'])
            ->and($this->reading->transactions()->where('narration', 'TRF FROM ADA OKAFOR')->sole()->suggestedCategory->name)->toBe('Sales')
            ->and($this->reading->refresh()->status)->toBe(UploadStatus::Completed);
    });

    it('still finishes the reading when the AI can’t suggest', function () {
        Exceptions::fake();
        $this->categorySuggester->failure = new RuntimeException('OpenAI is down');

        app(ReadStatement::class)->handle($this->reading);

        expect($this->reading->refresh()->status)->toBe(UploadStatus::Completed)
            ->and($this->reading->transactions()->whereNotNull('suggested_category_id')->count())->toBe(0);
        Exceptions::assertReported(RuntimeException::class);
    });
});

describe('when a row gets a category', function () {
    beforeEach(function () {
        $this->suggested = fn (string $narration, TransactionDirection $direction = TransactionDirection::Debit) => ($this->row)($narration, $direction, ['suggested_category_id' => ($this->category)('Other expenses')->id]);
    });

    it('drops the suggestion once a person or a rule files the row', function () {
        $byHand = ($this->suggested)('POS SHOPRITE');
        $byRule = ($this->suggested)('FUEL TOTAL');

        app(SetCategory::class)->handle([$byHand], ($this->category)('Stock purchases'));
        app(RememberCategoryRule::class)->handle($this->business, ($this->category)('Diesel & power'), TransactionDirection::Debit, 'FUEL TOTAL', User::factory()->create());

        expect($byHand->refresh()->suggested_category_id)->toBeNull()
            ->and($byRule->refresh()->suggested_category_id)->toBeNull();
    });

    it('drops the suggestion when the description is corrected, but not the amount', function () {
        $renamed = ($this->suggested)('POS SHOPRITE');
        $repriced = ($this->suggested)('POS SPAR');
        $person = User::factory()->create();

        app(CorrectTransaction::class)->handle($renamed, ['narration' => 'POS SHOPRITE LEKKI'], $person);
        app(CorrectTransaction::class)->handle($repriced, ['amount_kobo' => 123_400], $person);

        expect($renamed->refresh()->suggested_category_id)->toBeNull()
            ->and($repriced->refresh()->suggested_category_id)->not->toBeNull();
    });

    it('accepts every suggestion that still fits, as if a person chose it', function () {
        $sale = ($this->row)('TRF FROM ADA', TransactionDirection::Credit, ['suggested_category_id' => ($this->category)('Sales')->id]);
        $rent = ($this->row)('SHOP RENT', TransactionDirection::Debit, ['suggested_category_id' => ($this->category)('Rent')->id]);
        ($this->category)('Rent')->update(['archived_at' => now()]);

        expect(app(AcceptSuggestions::class)->handle($this->upload))->toBe(1)
            ->and($sale->refresh()->category->name)->toBe('Sales')
            ->and($sale->category_source)->toBe(CategorySource::Manual)
            ->and($sale->suggested_category_id)->toBeNull()
            ->and($rent->refresh()->category_id)->toBeNull();
    });
});
