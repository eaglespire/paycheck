<?php

namespace App\Services\Transfers;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Count working days between two dates, skipping weekends, so a transfer
 * sent on Friday and posted on Monday is one day apart, not three.
 *
 * Public holidays aren't skipped: their dates (Sallah especially) are only
 * announced shortly before. The matching window allows for one.
 */
final class WorkingDays
{
    /**
     * Beyond this many calendar days apart, dates are never close enough to
     * matter, so they aren't counted day by day.
     */
    private const int FarApartDays = 31;

    /**
     * Get the number of working days after the earlier date, up to and
     * including the later one. The same day, or Saturday to Sunday, is 0.
     */
    public static function between(CarbonInterface $first, CarbonInterface $second): int
    {
        $from = CarbonImmutable::instance($first)->startOfDay();
        $to = CarbonImmutable::instance($second)->startOfDay();

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        if ($from->diffInDays($to) > self::FarApartDays) {
            return PHP_INT_MAX;
        }

        $days = 0;

        for ($day = $from->addDay(); $day->lessThanOrEqualTo($to); $day = $day->addDay()) {
            if (! $day->isWeekend()) {
                $days++;
            }
        }

        return $days;
    }
}
