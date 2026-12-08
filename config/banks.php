<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Banks
    |--------------------------------------------------------------------------
    |
    | The bank list itself comes from Paystack ("php artisan banks:sync") and
    | lives in the banks table. This file only holds our own touches, keyed by
    | Paystack's bank slug. Never rename a slug here without checking Paystack.
    |
    */

    /*
    | Shown first in the bank picker, in this order. The rest follow A–Z.
    */
    'popular' => [
        'moniepoint-mfb-ng',
        'paycom',
        'guaranty-trust-bank',
        'access-bank',
        'zenith-bank',
        'united-bank-for-africa',
        'first-bank-of-nigeria',
        'palmpay',
        'kuda-bank',
        'wema-bank',
        'first-city-monument-bank',
        'fidelity-bank',
        'stanbic-ibtc-bank',
        'sterling-bank',
    ],

    /*
    | Never offered in the picker. Existing accounts at these banks still show.
    | Paystack-Titan holds Paystack's own virtual accounts, not business accounts.
    */
    'hidden' => [
        'titan-paystack',
    ],

    /*
    | Banks whose PDF statements StatementIQ can read. Add a slug only once its
    | statement format is supported.
    */
    'statement_import' => [],

    /*
    | Friendlier names than Paystack's. Logos are picked up automatically from
    | public/images/banks/{slug}.png (128px PNG, downloaded from each bank's own
    | website); use "logo" only to point a bank at another bank's file.
    */
    'overrides' => [
        'access-bank' => ['short_name' => 'Access Bank'],
        'access-bank-diamond' => ['short_name' => 'Access Bank (Diamond)'],
        'airtel-smartcash-psb-ng' => ['short_name' => 'SmartCash PSB'],
        'citibank-nigeria' => ['short_name' => 'Citibank'],
        'ecobank-nigeria' => ['short_name' => 'Ecobank'],
        'fairmoney-microfinance-bank-ng' => ['short_name' => 'FairMoney'],
        'first-bank-of-nigeria' => ['short_name' => 'First Bank'],
        'first-city-monument-bank' => ['short_name' => 'FCMB'],
        'guaranty-trust-bank' => ['short_name' => 'GTBank'],
        'hopepsb-ng' => ['short_name' => 'HopePSB'],
        'moniepoint-mfb-ng' => ['short_name' => 'Moniepoint'],
        'mtn-momo-psb-ng' => ['short_name' => 'MoMo PSB'],
        '9mobile-9payment-service-bank-ng' => ['short_name' => '9PSB'],
        'optimus-bank-ltd' => ['short_name' => 'Optimus Bank'],
        'paycom' => ['short_name' => 'OPay'],
        'premiumtrust-bank-ng' => ['short_name' => 'PremiumTrust Bank'],
        'renmoney-microfinance-bank-ng' => ['short_name' => 'RenMoney'],
        'signature-bank-ltd-ng' => ['short_name' => 'Signature Bank'],
        'sparkle-microfinance-bank' => ['short_name' => 'Sparkle'],
        'stanbic-ibtc-bank' => ['short_name' => 'Stanbic IBTC'],
        'the-alternative-bank-ng' => ['short_name' => 'The Alternative Bank'],
        'titan-bank' => ['short_name' => 'Titan Trust Bank'],
        'union-bank-of-nigeria' => ['short_name' => 'Union Bank'],
        'united-bank-for-africa' => ['short_name' => 'UBA'],
        'vfd' => ['short_name' => 'VFD Microfinance Bank'],
        'accion-microfinance-bank-ng' => ['short_name' => 'Accion MFB'],
        'zenith-bank-usd' => ['short_name' => 'Zenith Bank (USD)', 'logo' => 'zenith-bank.png'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Account name checks
    |--------------------------------------------------------------------------
    |
    | How many account names one person can look up per minute, so nobody can
    | use us to look up strangers' names in bulk, and how long an answer is
    | remembered so adding the account straight after doesn't ask Paystack again.
    |
    */

    'name_checks' => [
        'per_minute' => 10,
        'remember_minutes' => 10,
    ],

];
