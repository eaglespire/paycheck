<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * A successful Paystack card transaction, as returned by /transaction/verify.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function paystackTransaction(array $overrides = []): array
{
    return array_replace_recursive([
        'status' => 'success',
        'reference' => 'PC-TEST',
        'amount' => 2_500_000,
        'currency' => 'NGN',
        'paid_at' => '2026-12-08T09:30:00.000Z',
        'metadata' => ['purpose' => 'subscription_checkout'],
        'customer' => ['customer_code' => 'CUS_owner123', 'email' => 'owner@example.com'],
        'authorization' => [
            'authorization_code' => 'AUTH_reusable123',
            'bin' => '408408',
            'last4' => '4081',
            'exp_month' => '12',
            'exp_year' => '2030',
            'card_type' => 'visa ',
            'bank' => 'TEST BANK',
            'brand' => 'visa',
            'reusable' => true,
            'signature' => 'SIG_abc',
        ],
    ], $overrides);
}

/**
 * Sign a webhook body the way Paystack does, with the test secret key.
 */
function paystackSignature(string $payload): string
{
    return hash_hmac('sha512', $payload, (string) config('services.paystack.secret_key'));
}
