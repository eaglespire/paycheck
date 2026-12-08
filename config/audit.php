<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Request details
    |--------------------------------------------------------------------------
    |
    | Audit log entries are kept for good, but the IP address and browser
    | details on them are personal data under the Nigeria Data Protection Act.
    | They are cleared once an entry is this many months old.
    |
    */

    'forget_request_details_after_months' => 12,

];
