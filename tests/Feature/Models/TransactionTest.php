<?php

use App\Enums\TransactionDirection;
use App\Models\BankAccount;
use App\Models\Transaction;
use App\Models\Upload;

it('gives the same transaction in two overlapping statements the same fingerprint', function () {
    $account = BankAccount::factory()->create();
    $details = [
        'direction' => TransactionDirection::Credit,
        'amount_kobo' => 25_000_00,
        'balance_after_kobo' => 1_250_000_00,
        'transacted_on' => '2026-11-30',
        'reference' => '000013261130101500123456',
    ];

    $fromNovember = Transaction::factory()->for($account)->for(Upload::factory()->for($account->business))->create($details);
    $fromDecember = Transaction::factory()->for($account)->for(Upload::factory()->for($account->business))->create($details);

    expect($fromDecember->fingerprint)->toBe($fromNovember->fingerprint);
});

it('gives different fingerprints when a detail differs', function (array $difference) {
    $account = BankAccount::factory()->create();
    $details = [
        'direction' => TransactionDirection::Credit,
        'amount_kobo' => 25_000_00,
        'balance_after_kobo' => 1_250_000_00,
        'transacted_on' => '2026-11-30',
        'reference' => 'REF-1',
    ];

    $original = Transaction::factory()->for($account)->create($details);
    $other = Transaction::factory()->for($account)->create([...$details, ...$difference]);

    expect($other->fingerprint)->not->toBe($original->fingerprint);
})->with([
    'amount' => [['amount_kobo' => 25_000_01]],
    'balance after' => [['balance_after_kobo' => 1_275_000_00]],
    'date' => [['transacted_on' => '2026-12-01']],
    'direction' => [['direction' => TransactionDirection::Debit]],
    'reference' => [['reference' => 'REF-2']],
]);

it('gives the same details in two different accounts different fingerprints', function () {
    $details = ['amount_kobo' => 25_000_00, 'transacted_on' => '2026-11-30', 'reference' => 'REF-1'];

    $first = Transaction::factory()->create($details);
    $second = Transaction::factory()->create($details);

    expect($second->fingerprint)->not->toBe($first->fingerprint);
});

it('ignores case and surrounding spaces in the reference', function () {
    $account = BankAccount::factory()->create();
    $details = ['amount_kobo' => 25_000_00, 'transacted_on' => '2026-11-30'];

    $first = Transaction::factory()->for($account)->create([...$details, 'reference' => 'abc123']);
    $second = Transaction::factory()->for($account)->create([...$details, 'reference' => ' ABC123 ']);

    expect($second->fingerprint)->toBe($first->fingerprint);
});

it('updates the fingerprint when a detail is corrected', function () {
    $transaction = Transaction::factory()->create(['amount_kobo' => 25_000_00]);
    $before = $transaction->fingerprint;

    $transaction->update(['amount_kobo' => 52_000_00]);

    expect($transaction->fresh()->fingerprint)->not->toBe($before);
});

it('keeps a deleted transaction on record', function () {
    $transaction = Transaction::factory()->create();

    $transaction->delete();

    expect(Transaction::find($transaction->id))->toBeNull()
        ->and(Transaction::withTrashed()->find($transaction->id))->not->toBeNull();
});

it('belongs to the same business as its bank account', function () {
    $transaction = Transaction::factory()->create();

    expect($transaction->business_id)->toBe($transaction->bankAccount->business_id);
});
