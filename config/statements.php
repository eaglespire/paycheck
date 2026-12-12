<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Bank statement uploads
    |--------------------------------------------------------------------------
    |
    | Largest PDF accepted, in kilobytes.
    |
    */

    'max_upload_kb' => 10_240,

    /*
    |--------------------------------------------------------------------------
    | Reading statements with AI
    |--------------------------------------------------------------------------
    |
    | The model is a setting so models can be compared on real statements:
    | keep the cheapest one whose readings pass the balance check. Each
    | upload records the model it was read with and the tokens it used.
    |
    | Rough cost of a 5-page statement: Claude Opus 5.5 $0.20–0.30,
    | Claude Haiku 5.5 under $0.01.
    |
    */

    'reader' => [
        'model' => env('STATEMENTS_AI_MODEL', 'claude-opus-5-5'),

        // How hard the model works: low, medium, high, xhigh or max.
        'effort' => env('STATEMENTS_AI_EFFORT', 'medium'),

        // The most the model may write. A very long statement that needs
        // more fails with a message asking for it in parts.
        'max_tokens' => 64_000,

        // Seconds to wait for the reply to start, and between parts of it.
        'timeout' => 120,
    ],

];
