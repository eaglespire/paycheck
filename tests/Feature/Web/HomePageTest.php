<?php

use App\Models\User;

it('shows guests the product, the plans from config and a way to start a trial', function () {
    config([
        'billing.trial_days' => 14,
        'billing.vat.enabled' => false,
        'plans.plans.starter.amount_kobo' => 750_000,
        'plans.plans.compliance.available' => false,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Your real turnover, across every bank account')
        ->assertSee('Start your 14-day free trial')
        ->assertSee(route('register'))
        ->assertSee(route('login'))
        ->assertDontSee('Go to dashboard')
        ->assertSeeInOrder(['Starter', '₦7,500', 'Business', 'Compliance', 'Coming soon']);
});

it('sends signed-in people to their dashboard instead', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Go to dashboard')
        ->assertSee(route('dashboard'))
        ->assertDontSee('Start your 14-day free trial');
});
