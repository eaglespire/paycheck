<?php

use App\Enums\BusinessRole;
use App\Enums\SubscriptionPlan;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'Tunde Bakare']);
    $this->staff = User::factory()->create();
    $this->business = Business::factory()->withMember($this->owner)->create(['name' => 'Bakare Logistics']);
    $this->business->users()->attach($this->staff, ['role' => BusinessRole::Staff]);
});

describe('page', function () {
    it('shows the trial and the plans to choose from', function () {
        Subscription::factory()->for($this->business)->create(['trial_ends_at' => now()->addDays(9)->addHour()]);

        $this->actingAs($this->owner)
            ->get(route('businesses.billing', $this->business))
            ->assertOk()
            ->assertSee('10 days left in your free trial')
            ->assertSee('Choose Starter')
            ->assertSee('Choose Business')
            ->assertSee('₦7,500')
            ->assertSee('₦25,000')
            ->assertSee('Coming soon')
            ->assertSee('No payments yet');
    });

    it('shows an active plan with its card and payments', function () {
        $subscription = Subscription::factory()->for($this->business)->active(SubscriptionPlan::Business)->create();
        SubscriptionPayment::factory()->for($subscription)->paid()->create(['business_id' => $this->business->id, 'reference' => 'PC-RECEIPT-1']);

        $this->actingAs($this->owner)
            ->get(route('businesses.billing', $this->business))
            ->assertOk()
            ->assertSee('Business plan')
            ->assertSee('Visa ··4081')
            ->assertSee('Switch to Starter')
            ->assertSee('PC-RECEIPT-1')
            ->assertSee('Cancel subscription')
            ->assertDontSee('Choose Starter');
    });

    it('asks a business without a plan to choose one', function () {
        Subscription::factory()->for($this->business)->expired()->create();

        $this->actingAs($this->owner)
            ->get(route('businesses.billing', $this->business))
            ->assertOk()
            ->assertSee('No active plan')
            ->assertSee('Choose Business');
    });

    it('is for the owner only', function () {
        Subscription::factory()->for($this->business)->create();

        $this->actingAs($this->staff)
            ->get(route('businesses.billing', $this->business))
            ->assertForbidden();
    });

    it('links to billing in the sidebar for the owner only', function () {
        Subscription::factory()->for($this->business)->create();

        $this->actingAs($this->owner)->get(route('businesses.team', $this->business))->assertSee(route('businesses.billing', $this->business));
        $this->actingAs($this->staff)->get(route('businesses.team', $this->business))->assertDontSee(route('businesses.billing', $this->business));
    });
});

describe('notices on other pages', function () {
    it('warns every member when a payment failed, and lets the owner fix it', function () {
        Subscription::factory()->for($this->business)->pastDue()->create();

        $this->actingAs($this->owner)
            ->get(route('businesses.team', $this->business))
            ->assertSee('We couldn’t take your last payment.')
            ->assertSee('Update payment');

        $this->actingAs($this->staff)
            ->get(route('businesses.team', $this->business))
            ->assertSee('Ask the owner to update the card.')
            ->assertDontSee('Update payment');
    });

    it('says when the business is read-only', function () {
        Subscription::factory()->for($this->business)->expired()->create();

        $this->actingAs($this->staff)
            ->get(route('businesses.team', $this->business))
            ->assertSee('Bakare Logistics is read-only until the owner chooses a plan.');
    });

    it('shows no notice while the plan is fine', function () {
        Subscription::factory()->for($this->business)->active()->create();

        $this->actingAs($this->owner)
            ->get(route('businesses.team', $this->business))
            ->assertDontSee('read-only')
            ->assertDontSee('last payment');
    });
});

describe('return from Paystack', function () {
    beforeEach(function () {
        Queue::fake();
        $this->subscription = Subscription::factory()->for($this->business)->create();
        $this->payment = SubscriptionPayment::factory()->for($this->subscription)->create([
            'business_id' => $this->business->id,
            'user_id' => $this->owner->id,
            'reference' => 'PC-RETURN-1',
        ]);
    });

    it('confirms the payment with Paystack and shows the new plan', function () {
        Http::fake(['api.paystack.co/transaction/verify/PC-RETURN-1' => Http::response(['status' => true, 'data' => paystackTransaction(['reference' => 'PC-RETURN-1'])])]);

        $this->actingAs($this->owner)
            ->get(route('billing.callback', ['trxref' => 'PC-RETURN-1', 'reference' => 'PC-RETURN-1']))
            ->assertRedirect(route('businesses.billing', $this->business))
            ->assertSessionHas('toast', 'Payment received. You’re on the Business plan.');

        expect($this->payment->refresh()->isPaid())->toBeTrue();
    });

    it('explains a declined card', function () {
        Http::fake(['api.paystack.co/transaction/verify/PC-RETURN-1' => Http::response(['status' => true, 'data' => paystackTransaction(['reference' => 'PC-RETURN-1', 'status' => 'failed'])])]);

        $this->actingAs($this->owner)
            ->get(route('billing.callback', ['reference' => 'PC-RETURN-1']))
            ->assertRedirect(route('businesses.billing', $this->business))
            ->assertSessionHas('billingNotice.tone', 'error');
    });

    it('waits for the webhook when Paystack can’t be reached', function () {
        Http::fake(['api.paystack.co/*' => Http::failedConnection()]);

        $this->actingAs($this->owner)
            ->get(route('billing.callback', ['reference' => 'PC-RETURN-1']))
            ->assertRedirect(route('businesses.billing', $this->business))
            ->assertSessionHas('billingNotice.tone', 'pending');

        expect($this->payment->refresh()->status)->toBe(SubscriptionPayment::STATUS_PENDING);
    });

    it('doesn’t confirm another business’s payment', function () {
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->get(route('billing.callback', ['reference' => 'PC-RETURN-1']))
            ->assertNotFound();

        Http::assertNothingSent();
    });
});
