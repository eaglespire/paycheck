<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Supported banks
    |--------------------------------------------------------------------------
    |
    | Banks a business can add an account for, keyed by the value stored in
    | bank_accounts.bank. Never rename a key once accounts use it.
    |
    | "statement_import" marks the banks whose PDF statements StatementIQ can
    | read. Turn it on for a bank only once its statement format is supported.
    |
    */

    'gtbank' => ['name' => 'GTBank', 'statement_import' => false],
    'access' => ['name' => 'Access Bank', 'statement_import' => false],
    'zenith' => ['name' => 'Zenith Bank', 'statement_import' => false],
    'first_bank' => ['name' => 'First Bank', 'statement_import' => false],
    'uba' => ['name' => 'UBA', 'statement_import' => false],
    'moniepoint' => ['name' => 'Moniepoint', 'statement_import' => false],
    'opay' => ['name' => 'OPay', 'statement_import' => false],
    'kuda' => ['name' => 'Kuda', 'statement_import' => false],

];
