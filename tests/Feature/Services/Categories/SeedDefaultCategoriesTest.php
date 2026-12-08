<?php

use App\Enums\CategoryKind;
use App\Models\Business;
use App\Models\Category;
use App\Services\Categories\SeedDefaultCategories;

it('gives the business every starter category with its kind', function () {
    $business = Business::factory()->create();

    app(SeedDefaultCategories::class)->handle($business);

    expect($business->categories()->pluck('kind', 'name')->all())
        ->toEqual(SeedDefaultCategories::DEFAULTS);
});

it('files reversals and refunds as a transfer, so they never count as turnover', function () {
    $business = Business::factory()->create();

    app(SeedDefaultCategories::class)->handle($business);

    expect($business->categories()->firstWhere('name', 'Reversals & refunds')->kind)
        ->toBe(CategoryKind::Transfer);
});

it('leaves categories the business already has alone when run again', function () {
    $business = Business::factory()->create();
    $archivedSales = Category::factory()->for($business)->income()->archived()->create(['name' => 'Sales']);

    app(SeedDefaultCategories::class)->handle($business);
    app(SeedDefaultCategories::class)->handle($business);

    expect($business->categories()->count())->toBe(count(SeedDefaultCategories::DEFAULTS))
        ->and($archivedSales->fresh()->isArchived())->toBeTrue();
});

it('gives each business its own copy of the categories', function () {
    $first = Business::factory()->create();
    $second = Business::factory()->create();

    app(SeedDefaultCategories::class)->handle($first);
    app(SeedDefaultCategories::class)->handle($second);

    $first->categories()->where('name', 'Sales')->update(['name' => 'Cake sales']);

    expect($second->categories()->where('name', 'Sales')->exists())->toBeTrue()
        ->and($second->categories()->where('name', 'Cake sales')->exists())->toBeFalse();
});
