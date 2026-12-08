<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use App\Services\Billing\CompleteCheckout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Throwable;

class BillingCallbackController extends Controller
{
    /**
     * Paystack sends the payer here after checkout. Ask Paystack how the
     * payment went, then show the Billing page. If Paystack can't be reached,
     * its webhook finishes the job a little later.
     */
    public function __invoke(Request $request, CompleteCheckout $completeCheckout): RedirectResponse
    {
        $reference = $request->string('reference')->value() ?: $request->string('trxref')->value();
        $payment = SubscriptionPayment::query()->where('reference', $reference)->with('subscription.business')->first();

        if ($payment === null) {
            return redirect()->route('dashboard');
        }

        $business = $payment->subscription->business;
        Gate::authorize('manageBilling', $business);

        try {
            $payment = $completeCheckout->handle($reference) ?? $payment;
        } catch (Throwable $exception) {
            Log::warning('Could not confirm a Paystack checkout on return.', ['reference' => $reference, 'error' => $exception->getMessage()]);
        }

        $billing = redirect()->route('businesses.billing', $business);

        return match ($payment->status) {
            SubscriptionPayment::STATUS_SUCCESS => $billing->with('toast', __('Payment received. You’re on the :plan plan.', ['plan' => $payment->plan->label()])),
            SubscriptionPayment::STATUS_FAILED => $billing->with('billingNotice', ['tone' => 'error', 'message' => __('Your payment didn’t go through, so you haven’t been charged. Please try again or use another card.')]),
            default => $billing->with('billingNotice', ['tone' => 'pending', 'message' => __('We’re still waiting for Paystack to confirm your payment. This usually takes a minute; refresh the page to check.')]),
        };
    }
}
