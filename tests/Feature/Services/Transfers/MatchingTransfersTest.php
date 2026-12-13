<?php

use App\Enums\CategorySource;
use App\Enums\TransactionDirection;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Category;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\Upload;
use App\Models\User;
use App\Services\Categories\SeedDefaultCategories;
use App\Services\Statements\CorrectTransaction;
use App\Services\Statements\DeleteStatement;
use App\Services\Statements\DeleteStatementRow;
use App\Services\Statements\ReadStatement;
use App\Services\Transfers\MatchOwnTransfers;
use App\Services\Transfers\WorkingDays;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Tests\Fakes\FakeStatementReader;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->business = Business::factory()->withMember($this->owner)->create();
    Subscription::factory()->for($this->business)->create();
    app(SeedDefaultCategories::class)->handle($this->business);

    $this->gtbank = BankAccount::factory()->for($this->business)->atBank(Bank::factory()->slug('guaranty-trust-bank', 'Guaranty Trust Bank')->create())->create(['account_number' => '0123456789']);
    $this->moniepoint = BankAccount::factory()->for($this->business)->atBank(Bank::factory()->slug('moniepoint-mfb-ng', 'Moniepoint')->create())->create(['account_number' => '5012345678']);

    $this->row = fn (BankAccount $account, TransactionDirection $direction, string $date, int $kobo = 50_000_000, array $attributes = []): Transaction => Transaction::factory()->for($account)->create([
        'direction' => $direction,
        'amount_kobo' => $kobo,
        'transacted_on' => $date,
        ...$attributes,
    ]);
    $this->out = fn (string $date, array $attributes = []): Transaction => ($this->row)($this->gtbank, TransactionDirection::Debit, $date, 50_000_000, $attributes);
    $this->in = fn (string $date, array $attributes = [], ?BankAccount $account = null): Transaction => ($this->row)($account ?? $this->moniepoint, TransactionDirection::Credit, $date, 50_000_000, $attributes);

    $this->match = fn (Transaction ...$rows): int => app(MatchOwnTransfers::class)->handle($this->business, $rows);
    $this->ownTransfers = fn (): Category => $this->business->categories()->where('name', 'Between own accounts')->sole();
    $this->expectPaired = function (Transaction $one, Transaction $other): void {
        $one->refresh();
        $other->refresh();

        expect($one->matched_transaction_id)->toBe($other->id)
            ->and($other->matched_transaction_id)->toBe($one->id)
            ->and($one->category_id)->toBe(($this->ownTransfers)()->id)
            ->and($other->category_id)->toBe(($this->ownTransfers)()->id)
            ->and($one->category_source)->toBe(CategorySource::Matched)
            ->and($other->category_source)->toBe(CategorySource::Matched);
    };
    $this->expectUnpaired = function (Transaction ...$rows): void {
        foreach ($rows as $row) {
            $row = Transaction::withTrashed()->find($row->id);

            expect($row->matched_transaction_id)->toBeNull()
                ->and($row->category_source)->not->toBe(CategorySource::Matched);
        }
    };
});

describe('working days', function () {
    it('counts the working days between two dates, skipping weekends', function (string $from, string $to, int $days) {
        expect(WorkingDays::between(CarbonImmutable::parse($from), CarbonImmutable::parse($to)))->toBe($days)
            ->and(WorkingDays::between(CarbonImmutable::parse($to), CarbonImmutable::parse($from)))->toBe($days);
    })->with([
        'same day' => ['2026-11-04', '2026-11-04', 0],
        'next day' => ['2026-11-04', '2026-11-05', 1],
        'Friday to Monday' => ['2026-11-06', '2026-11-09', 1],
        'Saturday to Sunday' => ['2026-11-07', '2026-11-08', 0],
        'Thursday to Tuesday' => ['2026-11-05', '2026-11-10', 3],
    ]);
});

describe('pairing', function () {
    it('pairs money out of one account with the same money into another on the same day', function () {
        $out = ($this->out)('2026-11-04');
        $in = ($this->in)('2026-11-04');

        expect(($this->match)($out))->toBe(1);
        ($this->expectPaired)($out, $in);
    });

    it('pairs a transfer sent on Friday and posted on Monday', function () {
        $out = ($this->out)('2026-11-06');
        $in = ($this->in)('2026-11-09');

        ($this->match)($in);

        ($this->expectPaired)($out, $in);
    });

    it('uses the value date when it’s closer, as some banks post weekend transfers late', function () {
        $out = ($this->out)('2026-11-07');
        $in = ($this->in)('2026-11-16', ['value_date' => '2026-11-07']);

        ($this->match)($out);

        ($this->expectPaired)($out, $in);
    });

    it('pairs up to three working days apart when there’s no other match', function () {
        $out = ($this->out)('2026-11-05');
        $in = ($this->in)('2026-11-10');

        ($this->match)($out);

        ($this->expectPaired)($out, $in);
    });

    it('leaves rows more than three working days apart alone', function () {
        $out = ($this->out)('2026-11-02');
        $in = ($this->in)('2026-11-06');

        expect(($this->match)($out))->toBe(0);
        ($this->expectUnpaired)($out, $in);
    });

    it('only pairs the same amount, the other way, in another account', function () {
        $out = ($this->out)('2026-11-04');
        ($this->row)($this->moniepoint, TransactionDirection::Credit, '2026-11-04', 49_999_900);
        ($this->row)($this->moniepoint, TransactionDirection::Debit, '2026-11-04');
        ($this->row)($this->gtbank, TransactionDirection::Credit, '2026-11-04');

        expect(($this->match)($out))->toBe(0);
    });

    it('picks the closest when one is clearly closer', function () {
        $out = ($this->out)('2026-11-04');
        $sameDay = ($this->in)('2026-11-04');
        $later = ($this->in)('2026-11-05');

        ($this->match)($out);

        ($this->expectPaired)($out, $sameDay);
        ($this->expectUnpaired)($later);
    });

    it('leaves it for a person when two rows are as close as each other', function () {
        $kuda = BankAccount::factory()->for($this->business)->create();
        $out = ($this->out)('2026-11-04');
        $in = ($this->in)('2026-11-04');
        $other = ($this->in)('2026-11-04', [], $kuda);

        expect(($this->match)($out))->toBe(0);
        ($this->expectUnpaired)($out, $in, $other);
    });

    it('leaves a wider gap for a person when there’s more than one match', function () {
        $kuda = BankAccount::factory()->for($this->business)->create();
        $out = ($this->out)('2026-11-05');
        ($this->in)('2026-11-09');
        ($this->in)('2026-11-10', [], $kuda);

        expect(($this->match)($out))->toBe(0);
    });

    it('never pairs a row a person filed under a category', function () {
        $sales = $this->business->categories()->where('name', 'Sales')->sole();
        $out = ($this->out)('2026-11-04');
        $in = ($this->in)('2026-11-04', ['category_id' => $sales->id, 'category_source' => CategorySource::Manual]);

        expect(($this->match)($out))->toBe(0);
        expect($in->fresh()->category_id)->toBe($sales->id);
    });

    it('never pairs rows of another business', function () {
        $otherAccount = BankAccount::factory()->create();
        $out = ($this->out)('2026-11-04');
        ($this->row)($otherAccount, TransactionDirection::Credit, '2026-11-04');

        expect(($this->match)($out))->toBe(0);
    });

    it('files the pair under another transfer category if “Between own accounts” was renamed', function () {
        ($this->ownTransfers)()->update(['name' => 'Inter-account']);
        $out = ($this->out)('2026-11-04');
        $in = ($this->in)('2026-11-04');

        ($this->match)($out);

        expect($out->fresh()->category->name)->toBe('Inter-account')
            ->and($in->fresh()->matched_transaction_id)->toBe($out->id);
    });
});

describe('reading statements', function () {
    beforeEach(function () {
        Storage::fake('local');

        $this->read = function (BankAccount $account, array $transactions, string $accountNumber): Upload {
            $upload = Upload::factory()->for($this->business)->create(['bank_account_id' => $account->id, 'path' => "statements/{$account->id}.pdf"]);
            Storage::disk('local')->put($upload->path, '%PDF-1.4');
            $this->statementReader->answer(FakeStatementReader::statement([
                'account_number' => $accountNumber,
                'opening_balance' => '1000000.00',
                'closing_balance' => '1000000.00',
                'transactions' => $transactions,
            ]));
            app(ReadStatement::class)->handle($upload);

            return $upload;
        };
        $this->line = fn (string $date, ?string $in, ?string $out, string $balance): array => ['date' => $date, 'value_date' => null, 'description' => 'TRF '.($in ? 'FROM' : 'TO').' BOLA BAKES LTD', 'reference' => null, 'money_in' => $in, 'money_out' => $out, 'balance' => $balance];
    });

    it('pairs a new statement’s rows with an earlier statement of another account, before the rules and the AI', function () {
        $gtbank = ($this->read)($this->gtbank, [($this->line)('2026-11-06', null, '500000.00', '500000.00'), ($this->line)('2026-11-20', '500000.00', null, '1000000.00')], '0123456789');
        $askedAiBefore = count($this->categorySuggester->calls);
        $moniepoint = ($this->read)($this->moniepoint, [($this->line)('2026-11-09', '500000.00', null, '1500000.00'), ($this->line)('2026-11-20', null, '500000.00', '1000000.00')], '5012345678');

        $rows = Transaction::query()->whereIn('upload_id', [$gtbank->id, $moniepoint->id])->orderBy('transacted_on')->orderBy('id')->get();

        expect($rows->every(fn (Transaction $row): bool => $row->category_source === CategorySource::Matched))->toBeTrue()
            ->and($rows->firstWhere('transacted_on', CarbonImmutable::parse('2026-11-06'))->matchedTransaction->bank_account_id)->toBe($this->moniepoint->id)
            ->and($this->categorySuggester->calls)->toHaveCount($askedAiBefore);
    });

    it('unpairs the other account’s half when a statement is read again or deleted', function () {
        $out = ($this->out)('2026-11-06');
        $moniepoint = ($this->read)($this->moniepoint, [($this->line)('2026-11-06', '500000.00', null, '1500000.00'), ($this->line)('2026-11-07', null, '500000.00', '1000000.00')], '5012345678');
        expect($out->fresh()->matched_transaction_id)->not->toBeNull();

        app(DeleteStatement::class)->handle($moniepoint, $this->owner);

        ($this->expectUnpaired)($out);
        expect($out->fresh()->category_id)->toBeNull();
    });
});

describe('when a person changes a paired row', function () {
    beforeEach(function () {
        $this->pairedOut = ($this->out)('2026-11-04');
        $this->pairedIn = ($this->in)('2026-11-04');
        ($this->match)($this->pairedOut);
    });

    it('unpairs both halves when either is corrected to a different amount', function () {
        app(CorrectTransaction::class)->handle($this->pairedIn, ['amount_kobo' => 40_000_000], $this->owner);

        ($this->expectUnpaired)($this->pairedOut, $this->pairedIn);
    });

    it('pairs a row again when a correction makes it match', function () {
        $misread = ($this->in)('2026-11-12', ['amount_kobo' => 7_000_000]);
        $out = ($this->out)('2026-11-12', ['amount_kobo' => 7_500_000]);

        app(CorrectTransaction::class)->handle($misread, ['amount_kobo' => 7_500_000], $this->owner);

        ($this->expectPaired)($out, $misread);
    });

    it('unpairs the other half when one is deleted', function () {
        app(DeleteStatementRow::class)->handle($this->pairedOut, $this->owner);

        ($this->expectUnpaired)($this->pairedIn);
        expect($this->pairedIn->fresh()->category_id)->toBeNull();
    });
});
