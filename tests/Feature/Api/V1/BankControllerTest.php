<?php

use App\Models\Bank;
use App\Models\User;

it('returns 401 for a guest', function () {
    $this->getJson(route('api.v1.banks.index'))->assertUnauthorized();
});

it('lists the selectable banks, popular first, with names, codes, currency and logos', function () {
    config()->set('banks.popular', ['paycom']);
    config()->set('banks.hidden', ['titan-paystack']);
    config()->set('banks.overrides', ['paycom' => ['short_name' => 'OPay']]);
    Bank::factory()->slug('zenith-bank-usd', 'Zenith Bank')->usd()->create(['code' => '057']);
    Bank::factory()->slug('paycom', 'OPay Digital Services Limited (OPay)')->create(['code' => '999992']);
    Bank::factory()->slug('titan-paystack', 'Paystack-Titan')->create();
    Bank::factory()->slug('closed-bank', 'Closed Bank')->inactive()->create();

    $this->actingAs(User::factory()->create())
        ->getJson(route('api.v1.banks.index'))
        ->assertOk()
        ->assertExactJson([
            'data' => [
                [
                    'id' => 'paycom',
                    'name' => 'OPay',
                    'full_name' => 'OPay Digital Services Limited (OPay)',
                    'code' => '999992',
                    'currency' => 'NGN',
                    'logo_url' => asset('images/banks/paycom.png'),
                    'is_popular' => true,
                    'statement_import' => false,
                ],
                [
                    'id' => 'zenith-bank-usd',
                    'name' => 'Zenith Bank',
                    'full_name' => 'Zenith Bank',
                    'code' => '057',
                    'currency' => 'USD',
                    'logo_url' => null,
                    'is_popular' => false,
                    'statement_import' => false,
                ],
            ],
        ]);
});
