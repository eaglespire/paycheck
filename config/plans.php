<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Subscription plans
    |--------------------------------------------------------------------------
    |
    | Monthly prices in kobo (₦1 = 100 kobo). Changing a price makes
    | "php artisan billing:sync-plans" create a new Paystack plan; existing
    | subscribers keep their old price until they change plan.
    |
    | Limits are stored now and enforced as each module is built. Null means
    | unlimited. "available" hides a plan from the Billing page.
    |
    */

    'plans' => [
        'starter' => [
            'name' => 'Starter',
            'amount_kobo' => 750_000,
            'available' => true,
            'description' => 'For small shops and vendors.',
            'features' => [
                'Check up to 300 payments a month',
                '5 bank statement conversions a month',
                'Basic invoices and receipts',
                'Small-company exemption tracker',
            ],
            'limits' => [
                'payment_checks_per_month' => 300,
                'statement_conversions_per_month' => 5,
                'staff_logins' => 0,
            ],
        ],

        'business' => [
            'name' => 'Business',
            'amount_kobo' => 2_500_000,
            'available' => true,
            'description' => 'For busy retailers, schools and clinics.',
            'features' => [
                'Unlimited payment checks',
                '3 staff logins',
                '20 bank statement conversions a month',
                'Payment reminders and reports',
            ],
            'limits' => [
                'payment_checks_per_month' => null,
                'statement_conversions_per_month' => 20,
                'staff_logins' => 3,
            ],
        ],

        // Hidden until DigiTax's partner pricing is known; there is also a per-invoice fee.
        'compliance' => [
            'name' => 'Compliance',
            'amount_kobo' => 4_500_000,
            'available' => false,
            'description' => 'For suppliers to corporates and government.',
            'features' => [
                'Everything in Business',
                'NRS e-invoicing with IRN and QR code',
            ],
            'limits' => [
                'payment_checks_per_month' => null,
                'statement_conversions_per_month' => 20,
                'staff_logins' => 3,
            ],
        ],

        // Switched on with accountant access to client businesses.
        'accountant' => [
            'name' => 'Accountant',
            'amount_kobo' => 6_000_000,
            'available' => false,
            'description' => 'For accountants and bookkeepers.',
            'features' => [
                '10 client businesses',
                'Client dashboard',
                'Bulk statement conversion',
            ],
            'limits' => [
                'client_businesses' => 10,
            ],
        ],
    ],

];
