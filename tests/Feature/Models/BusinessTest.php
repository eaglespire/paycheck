<?php

use App\Models\BankAccount;
use App\Models\Business;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Upload;

it('keeps a deleted business and its transactions on record', function () {
    $transaction = Transaction::factory()->create();
    $business = $transaction->business;

    $business->delete();

    expect(Business::withTrashed()->find($business->id))->not->toBeNull()
        ->and(Transaction::find($transaction->id))->not->toBeNull();
});

it('removes all of its records when a business is permanently deleted', function () {
    $account = BankAccount::factory()->create();
    $business = $account->business;
    $category = Category::factory()->for($business)->income()->create();
    $upload = Upload::factory()->for($business)->for($account)->create();
    Transaction::factory()->for($account)->for($upload)->for($category)->create();

    $business->forceDelete();

    expect(BankAccount::withTrashed()->count())->toBe(0)
        ->and(Category::count())->toBe(0)
        ->and(Upload::count())->toBe(0)
        ->and(Transaction::withTrashed()->count())->toBe(0);
});
