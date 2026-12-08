<?php

use App\Models\BankAccount;
use App\Models\Business;
use Illuminate\Database\UniqueConstraintViolationException;

it('shows the bank name from config', function () {
    $account = BankAccount::factory()->atBank('first_bank')->make();

    expect($account->bankName())->toBe('First Bank');
});

it('falls back to the stored key for a bank that is no longer in config', function () {
    $account = BankAccount::factory()->atBank('old_bank')->make();

    expect($account->bankName())->toBe('old_bank');
});

it('defaults the currency to naira', function () {
    $account = Business::factory()->create()->bankAccounts()->create([
        'bank' => 'gtbank',
        'account_name' => 'Bakare Logistics Ltd',
        'account_number' => '0123456789',
    ]);

    expect($account->currency)->toBe('NGN');
});

it('rejects the same account twice in one business, even after it was deleted', function () {
    $existing = BankAccount::factory()->atBank('gtbank')->create(['account_number' => '0123456789']);
    $existing->delete();

    BankAccount::factory()->for($existing->business)->atBank('gtbank')->create(['account_number' => '0123456789']);
})->throws(UniqueConstraintViolationException::class);

it('allows two businesses to record the same account', function () {
    BankAccount::factory()->atBank('gtbank')->create(['account_number' => '0123456789']);
    BankAccount::factory()->atBank('gtbank')->create(['account_number' => '0123456789']);

    expect(BankAccount::count())->toBe(2);
});

it('keeps a deleted account on record', function () {
    $account = BankAccount::factory()->create();

    $account->delete();

    expect(BankAccount::find($account->id))->toBeNull()
        ->and(BankAccount::withTrashed()->find($account->id))->not->toBeNull();
});
