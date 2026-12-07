<?php

use App\Models\Business;
use Carbon\CarbonImmutable;

it('works out the financial year that contains a given day', function (int $startMonth, string $day, string $expectedStart, string $expectedEnd) {
    $business = Business::factory()->make(['financial_year_start_month' => $startMonth]);

    [$start, $end] = $business->financialYear(CarbonImmutable::parse($day, 'Africa/Lagos'));

    expect($start->toDateString())->toBe($expectedStart)
        ->and($end->toDateString())->toBe($expectedEnd);
})->with([
    'calendar year' => [1, '2026-12-07', '2026-01-01', '2026-12-31'],
    'April year, after the start' => [4, '2026-12-07', '2026-04-01', '2027-03-31'],
    'April year, before the start' => [4, '2026-02-15', '2025-04-01', '2026-03-31'],
    'first day of the year' => [7, '2026-07-01', '2026-07-01', '2027-06-30'],
    'last day of the year' => [7, '2026-06-30', '2025-07-01', '2026-06-30'],
]);

it('uses Lagos time, so the new year starts at midnight in Nigeria, not in UTC', function () {
    $business = Business::factory()->make(['financial_year_start_month' => 1]);

    // 23:30 UTC on 31 December is 00:30 on 1 January in Lagos.
    [$start] = $business->financialYear(CarbonImmutable::parse('2026-12-31 23:30', 'UTC'));

    expect($start->toDateString())->toBe('2027-01-01');
});

it('excludes professional services firms from the small-company exemption', function () {
    expect(Business::factory()->make(['is_professional_services' => true])->canClaimSmallCompanyExemption())->toBeFalse()
        ->and(Business::factory()->make(['is_professional_services' => false])->canClaimSmallCompanyExemption())->toBeTrue();
});
