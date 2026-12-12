<?php

use App\Enums\AuditEvent;
use App\Enums\TransactionDirection;
use App\Enums\TransactionSource;
use App\Enums\UploadStatus;
use App\Exceptions\StatementUnreadable;
use App\Jobs\ReadBankStatement;
use App\Models\AuditLog;
use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Transaction;
use App\Models\Upload;
use App\Services\Statements\ReadStatement;
use Illuminate\Support\Facades\Storage;
use Tests\Fakes\FakeStatementReader;

beforeEach(function () {
    Storage::fake('local');

    $this->business = Business::factory()->create();
    $this->account = BankAccount::factory()->for($this->business)->create(['account_number' => '0123456789']);
    $this->upload = Upload::factory()->for($this->business)->create([
        'bank_account_id' => $this->account->id,
        'path' => 'statements/test.pdf',
    ]);
    Storage::disk('local')->put('statements/test.pdf', '%PDF-1.4 the statement');

    $this->read = fn (?Upload $upload = null) => app(ReadStatement::class)->handle($upload ?? $this->upload);
});

it('saves every row and marks a statement that adds up as done', function () {
    ($this->read)();

    $upload = $this->upload->fresh();
    $rows = $upload->transactions()->orderBy('transacted_on')->get();

    expect($upload->status)->toBe(UploadStatus::Completed)
        ->and($upload->period_start->toDateString())->toBe('2026-11-01')
        ->and($upload->opening_balance_kobo)->toBe(10_000_000)
        ->and($upload->closing_balance_kobo)->toBe(13_000_000)
        ->and($upload->summary('rows'))->toBe(2)
        ->and($upload->summary('saved'))->toBe(2)
        ->and($upload->summary('account_matches'))->toBeTrue()
        ->and($upload->summary('balance_check.result'))->toBe('passed')
        ->and($upload->ai_model)->toBe('fake-model')
        ->and($upload->ai_input_tokens)->toBe(12_000)
        ->and($upload->ai_output_tokens)->toBe(3_000)
        ->and($this->statementReader->reads)->toBe(['%PDF-1.4 the statement']);

    expect($rows)->toHaveCount(2)
        ->and($rows[0]->business_id)->toBe($this->business->id)
        ->and($rows[0]->bank_account_id)->toBe($this->account->id)
        ->and($rows[0]->direction)->toBe(TransactionDirection::Credit)
        ->and($rows[0]->amount_kobo)->toBe(5_000_000)
        ->and($rows[0]->balance_after_kobo)->toBe(15_000_000)
        ->and($rows[0]->narration)->toBe('TRF FROM ADA OKAFOR')
        ->and($rows[0]->source)->toBe(TransactionSource::Statement)
        ->and($rows[1]->direction)->toBe(TransactionDirection::Debit);

    expect(AuditLog::where('event', AuditEvent::StatementRead)->sole()->properties)->toMatchArray(['rows' => 2]);
});

it('asks for a review when the figures don’t add up, and keeps the rows', function () {
    $this->statementReader->answer(FakeStatementReader::statement(['closing_balance' => '140000.00']));

    ($this->read)();

    expect($this->upload->fresh()->status)->toBe(UploadStatus::NeedsReview)
        ->and($this->upload->fresh()->summary('balance_check.totals_add_up'))->toBeFalse()
        ->and($this->upload->transactions()->count())->toBe(2);
});

it('asks for a review when the account number is for another account', function () {
    $this->statementReader->answer(FakeStatementReader::statement(['account_number' => '9876543210']));

    ($this->read)();

    expect($this->upload->fresh()->status)->toBe(UploadStatus::NeedsReview)
        ->and($this->upload->fresh()->summary('account_matches'))->toBeFalse();
});

it('compares only the digits a masked account number shows', function (string $printed, ?bool $matches) {
    $this->statementReader->answer(FakeStatementReader::statement(['account_number' => $printed]));

    ($this->read)();

    expect($this->upload->fresh()->summary('account_matches'))->toBe($matches);
})->with([
    'masked, same ending' => ['012****789', true],
    'masked, other ending' => ['012****111', false],
    'spaces' => ['0123 456 789', true],
    'too little shown' => ['XXXXXXXX89', null],
]);

it('skips rows another statement already saved, when the running balance matches too', function () {
    $earlier = Upload::factory()->for($this->business)->completed()->create(['bank_account_id' => $this->account->id]);
    $saved = new Transaction([
        'bank_account_id' => $this->account->id,
        'upload_id' => $earlier->id,
        'direction' => TransactionDirection::Credit,
        'amount_kobo' => 5_000_000,
        'balance_after_kobo' => 15_000_000,
        'transacted_on' => '2026-11-03',
        'narration' => 'TRF FROM ADA OKAFOR',
        'reference' => 'REF001',
        'source' => TransactionSource::Statement,
    ]);
    $saved->business_id = $this->business->id;
    $saved->save();

    ($this->read)();

    expect($this->upload->fresh()->summary('saved'))->toBe(1)
        ->and($this->upload->fresh()->summary('skipped_duplicates'))->toBe(1)
        ->and(Transaction::where('bank_account_id', $this->account->id)->count())->toBe(2);
});

it('keeps matching rows that have no running balance, since they may be two real payments', function () {
    $statement = FakeStatementReader::statement(['opening_balance' => null, 'closing_balance' => null]);
    $statement['transactions'] = array_map(fn (array $row) => [...$row, 'balance' => null], $statement['transactions']);
    $this->statementReader->answer($statement);

    ($this->read)();
    $second = Upload::factory()->for($this->business)->create(['bank_account_id' => $this->account->id, 'path' => 'statements/test.pdf']);
    ($this->read)($second);

    expect($second->fresh()->summary('saved'))->toBe(2)
        ->and($second->fresh()->status)->toBe(UploadStatus::NeedsReview);
});

it('replaces its own rows when read again', function () {
    ($this->read)();
    ($this->read)();

    expect($this->upload->transactions()->count())->toBe(2);
});

it('fails with the reason when the file can’t be read', function () {
    $this->statementReader->fail(StatementUnreadable::notAStatement());

    ($this->read)();

    expect($this->upload->fresh())
        ->status->toBe(UploadStatus::Failed)
        ->failure_reason->toContain('doesn’t look like a bank statement')
        ->and($this->upload->transactions()->count())->toBe(0)
        ->and(AuditLog::where('event', AuditEvent::StatementReadFailed)->exists())->toBeTrue();
});

it('lets other errors through so the job can retry', function () {
    $this->statementReader->fail(new RuntimeException('Overloaded'));

    expect(fn () => ($this->read)())->toThrow(RuntimeException::class, 'Overloaded')
        ->and($this->upload->fresh()->status)->toBe(UploadStatus::Processing);
});

it('marks the statement failed when the job gives up', function () {
    (new ReadBankStatement($this->upload))->failed(new RuntimeException('Overloaded'));

    expect($this->upload->fresh())
        ->status->toBe(UploadStatus::Failed)
        ->failure_reason->toContain('Upload it again in a few minutes');
});
