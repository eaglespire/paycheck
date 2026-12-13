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
    | The provider and model are settings so they can be compared on real
    | statements: keep the cheapest one whose readings pass the balance
    | check. Each upload records the model it was read with and the tokens
    | it used. Both providers get the same instructions and answer shape.
    |
    | Price per million tokens (in / out), December 2026:
    | gpt-6.3-astra $8 / $40, gpt-6-luna $0.10 / $0.50,
    | claude-opus-5-5 $4 / $20, claude-haiku-5-5 $0.10 / $0.50.
    |
    */

    'reader' => [
        // Who reads statements: openai or anthropic.
        'driver' => env('STATEMENTS_AI_DRIVER', 'openai'),

        'openai' => [
            'model' => env('STATEMENTS_OPENAI_MODEL', 'gpt-6-luna'),

            // Seconds to wait for the whole reply. Kept well under the
            // queue job's 600-second limit.
            'timeout' => 280,
        ],

        'anthropic' => [
            'model' => env('STATEMENTS_ANTHROPIC_MODEL', 'claude-opus-5-5'),

            // Seconds to wait for the reply to start, and between parts of it.
            'timeout' => 120,
        ],

        // How hard the model works: low, medium, high, xhigh or max.
        'effort' => env('STATEMENTS_AI_EFFORT', 'medium'),

        // The most the model may write, thinking included. A very long
        // statement that needs more fails with a message asking for it in parts.
        'max_tokens' => 64_000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Suggesting categories with AI
    |--------------------------------------------------------------------------
    |
    | After a statement is read and the rules have run, the rows still
    | uncategorised are sent to OpenAI (description, money in or out and
    | amount only) for a suggested category. Suggestions are shown until a
    | person confirms them. Off when there's no OpenAI key, or with
    | STATEMENTS_AI_SUGGESTIONS=false.
    |
    */

    'suggestions' => [
        'enabled' => env('STATEMENTS_AI_SUGGESTIONS', true),

        'model' => env('STATEMENTS_SUGGESTIONS_MODEL', 'gpt-6-luna'),

        'effort' => env('STATEMENTS_SUGGESTIONS_EFFORT', 'low'),

        // Seconds to wait. A person may be waiting on the page.
        'timeout' => 60,

        // Most different descriptions sent in one request; more are sent in batches.
        'batch_size' => 200,

        // The most the model may write per batch, thinking included.
        'max_tokens' => 16_000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Money moved between the business's own accounts
    |--------------------------------------------------------------------------
    |
    | Money out of one account and the same amount into another are paired
    | as a transfer between own accounts, so neither counts as income or
    | spending. Days are working days (weekends skipped), measured between
    | whichever of the transaction and value dates are closest, because
    | some banks post weekend transfers on Monday. Within "sure_within" the
    | closest match is paired; up to "within" only a match with no rival is.
    |
    */

    'transfers' => [
        'within_working_days' => 3,
        'sure_within_working_days' => 1,
    ],

];
