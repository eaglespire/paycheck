<?php

use App\Models\BankAccount;
use App\Models\Transaction;
use App\Models\Upload;

it('keeps a deleted statement on record, still linked to its transactions', function () {
    $account = BankAccount::factory()->create();
    $upload = Upload::factory()->for($account->business)->for($account)->create();
    $transaction = Transaction::factory()->for($account)->for($upload)->create();

    $upload->delete();

    expect(Upload::find($upload->id))->toBeNull()
        ->and($transaction->fresh()->upload_id)->toBe($upload->id)
        ->and(Upload::withTrashed()->find($upload->id))->not->toBeNull();
});
