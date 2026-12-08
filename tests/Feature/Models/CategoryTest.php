<?php

use App\Enums\CategoryKind;
use App\Models\Business;
use App\Models\Category;

it('leaves archived categories out of the active list', function () {
    $business = Business::factory()->create();
    $rent = Category::factory()->for($business)->create(['name' => 'Rent']);
    Category::factory()->for($business)->archived()->create(['name' => 'Generator fuel']);

    expect($business->categories()->active()->pluck('id')->all())->toBe([$rent->id]);
});

test('only income counts toward turnover', function (CategoryKind $kind, bool $counts) {
    expect($kind->countsTowardTurnover())->toBe($counts);
})->with([
    'income' => [CategoryKind::Income, true],
    'expense' => [CategoryKind::Expense, false],
    'transfer' => [CategoryKind::Transfer, false],
    'financing' => [CategoryKind::Financing, false],
]);
