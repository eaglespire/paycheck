<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Free trial
    |--------------------------------------------------------------------------
    |
    | Only the first business an owner creates gets a free trial, so making a
    | new business can't restart it. No card is needed to start.
    |
    */

    'trial_days' => 14,

    // Email the owner this many days before the trial ends.
    'trial_reminder_days' => 3,

    /*
    |--------------------------------------------------------------------------
    | Failed payments
    |--------------------------------------------------------------------------
    |
    | After a renewal fails, the business keeps full access for this many days
    | while Paystack retries the card. Then it becomes read-only.
    |
    */

    'grace_days' => 7,

    /*
    |--------------------------------------------------------------------------
    | VAT
    |--------------------------------------------------------------------------
    |
    | Off until we are VAT-registered. When on, VAT is added to each plan's
    | price and new Paystack plans are made at the higher amount.
    |
    */

    'vat' => [
        'enabled' => false,
        'rate_percent' => 7.5,
    ],

];
