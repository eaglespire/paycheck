<?php

use App\Models\Bank;

beforeEach(function () {
    config()->set('banks.popular', ['paycom', 'guaranty-trust-bank']);
    config()->set('banks.hidden', ['titan-paystack']);
    config()->set('banks.overrides', [
        'paycom' => ['short_name' => 'OPay'],
        'guaranty-trust-bank' => ['short_name' => 'GTBank'],
        'zenith-bank-usd' => ['short_name' => 'Zenith Bank (USD)', 'logo' => 'zenith-bank.png'],
    ]);
});

it('lists popular banks first in the configured order, then the rest A–Z', function () {
    Bank::factory()->slug('wema-bank', 'Wema Bank')->create();
    Bank::factory()->slug('guaranty-trust-bank', 'Guaranty Trust Bank')->create();
    Bank::factory()->slug('access-bank', 'Access Bank')->create();
    Bank::factory()->slug('paycom', 'OPay Digital Services Limited (OPay)')->create();

    expect(Bank::forPicker()->map->displayName()->all())->toBe(['OPay', 'GTBank', 'Access Bank', 'Wema Bank']);
});

it('leaves hidden and inactive banks out of the picker', function () {
    Bank::factory()->slug('access-bank', 'Access Bank')->create();
    Bank::factory()->slug('titan-paystack', 'Paystack-Titan')->create();
    Bank::factory()->slug('old-bank', 'Old Bank')->inactive()->create();

    expect(Bank::forPicker()->pluck('slug')->all())->toBe(['access-bank']);
});

it('uses our short name when there is one, and Paystack’s name otherwise', function () {
    expect(Bank::factory()->slug('paycom', 'OPay Digital Services Limited (OPay)')->make()->displayName())->toBe('OPay')
        ->and(Bank::factory()->slug('wema-bank', 'Wema Bank')->make()->displayName())->toBe('Wema Bank');
});

it('finds the logo named after the slug, or the one an override points to', function () {
    expect(Bank::factory()->slug('zenith-bank')->make()->logoUrl())->toBe(asset('images/banks/zenith-bank.png'))
        ->and(Bank::factory()->slug('zenith-bank-usd')->make()->logoUrl())->toBe(asset('images/banks/zenith-bank.png'))
        ->and(Bank::factory()->slug('bank-without-a-logo')->make()->logoUrl())->toBeNull();
});

it('makes initials from the name for banks without a logo', function (string $name, string $initials) {
    expect(Bank::factory()->make(['slug' => 'some-bank', 'name' => $name])->initials())->toBe($initials);
})->with([
    'two words' => ['Lotus Bank', 'LB'],
    'one word' => ['Paga', 'PA'],
    'an acronym' => ['UBA', 'UBA'],
    'brackets and dashes' => ['Paystack-Titan', 'PT'],
]);

it('keeps the same badge colour for a bank every time', function () {
    $bank = Bank::factory()->make(['slug' => 'lotus-bank']);

    expect($bank->badgeColour())->toBe($bank->badgeColour())->toStartWith('bg-');
});

it('can check account names only for naira accounts at banks that take transfers', function () {
    expect(Bank::factory()->make()->supportsNameCheck())->toBeTrue()
        ->and(Bank::factory()->usd()->make()->supportsNameCheck())->toBeFalse()
        ->and(Bank::factory()->withoutTransfers()->make()->supportsNameCheck())->toBeFalse();
});
