<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Small-company threshold
    |--------------------------------------------------------------------------
    |
    | Under the Nigeria Tax Act 2025, a company with annual turnover at or
    | below this amount (and fixed assets at or below the limit below) is a
    | small company and pays 0% company income tax. Professional services
    | firms cannot qualify. Amounts are in kobo.
    |
    | Review these against current NRS guidance before relying on them.
    |
    */

    'small_company' => [
        'turnover_threshold_kobo' => 100_000_000_00,
        'fixed_assets_threshold_kobo' => 250_000_000_00,

        // Warn once turnover reaches this share of the threshold, in percent.
        'warning_percent' => 80,
    ],

];
