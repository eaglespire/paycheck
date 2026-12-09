<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Team invitations
    |--------------------------------------------------------------------------
    |
    | How long an invitation link stays valid, and how many invitations one
    | person can send per hour before being rate limited.
    |
    */

    'invitations' => [
        'expire_after_days' => 7,
        'per_hour' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Accounting firm link requests
    |--------------------------------------------------------------------------
    |
    | How long a request from an accounting firm to link an existing business
    | stays valid. Sending shares the invitations rate limit above.
    |
    */

    'link_requests' => [
        'expire_after_days' => 7,
    ],

];
