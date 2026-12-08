<?php

use App\Models\Bank;
use App\Models\BankAccount;
use Illuminate\Database\UniqueConstraintViolationException;

it('groups a ten-digit account number for reading', function () {
    expect(BankAccount::factory()->make(['account_number' => '0123456789'])->formattedAccountNumber())->toBe('0123 456 789')
        ->and(BankAccount::factory()->make(['account_number' => '12345'])->formattedAccountNumber())->toBe('12345');
});

it('rejects the same account twice in one business, even after it was deleted', function () {
    $bank = Bank::factory()->create();
    $existing = BankAccount::factory()->atBank($bank)->create(['account_number' => '0123456789']);
    $existing->delete();

    BankAccount::factory()->for($existing->business)->atBank($bank)->create(['account_number' => '0123456789']);
})->throws(UniqueConstraintViolationException::class);

it('allows the same number at two banks, such as a naira and a dollar account', function () {
    $naira = Bank::factory()->slug('zenith-bank')->create();
    $dollar = Bank::factory()->slug('zenith-bank-usd')->usd()->create();
    $account = BankAccount::factory()->atBank($naira)->create(['account_number' => '0123456789']);

    BankAccount::factory()->for($account->business)->atBank($dollar)->create(['account_number' => '0123456789']);

    expect($account->business->bankAccounts()->pluck('currency')->all())->toBe(['NGN', 'USD']);
});

it('allows two businesses to record the same account', function () {
    $bank = Bank::factory()->create();
    BankAccount::factory()->atBank($bank)->create(['account_number' => '0123456789']);
    BankAccount::factory()->atBank($bank)->create(['account_number' => '0123456789']);

    expect(BankAccount::count())->toBe(2);
});

it('keeps a deleted account on record', function () {
    $account = BankAccount::factory()->create();

    $account->delete();

    expect(BankAccount::find($account->id))->toBeNull()
        ->and(BankAccount::withTrashed()->find($account->id))->not->toBeNull();
});
