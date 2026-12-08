<?php

use App\Models\BankAccount;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Upload;
use Illuminate\Database\Eloquent\Model;

test('records in URLs are identified by their ULID, not their number', function (string $model) {
    /** @var Model $record */
    $record = $model::factory()->create();

    expect($record->getRouteKey())->toBe($record->ulid)
        ->and(str($record->ulid)->isUlid())->toBeTrue();
})->with([
    'bank account' => BankAccount::class,
    'category' => Category::class,
    'transaction' => Transaction::class,
    'upload' => Upload::class,
]);
