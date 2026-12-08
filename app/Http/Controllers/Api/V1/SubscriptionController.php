<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CancelSubscriptionRequest;
use App\Http\Requests\Api\V1\ChangePlanRequest;
use App\Http\Requests\Api\V1\StartCheckoutRequest;
use App\Http\Resources\V1\SubscriptionPaymentResource;
use App\Http\Resources\V1\SubscriptionResource;
use App\Integrations\Paystack\PaystackClient;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\Billing\CancelSubscription;
use App\Services\Billing\ChangePlan;
use App\Services\Billing\ResumeSubscription;
use App\Services\Billing\StartCheckout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * A business's subscription: its plan, card and payments. Owner only.
 */
class SubscriptionController extends Controller
{
    /**
     * Show the subscription.
     */
    public function show(Business $business): SubscriptionResource
    {
        return new SubscriptionResource($business->subscription()->sole());
    }

    /**
     * List payments, newest first.
     */
    public function payments(Business $business): AnonymousResourceCollection
    {
        return SubscriptionPaymentResource::collection(
            $business->subscriptionPayments()
                ->where('status', '!=', SubscriptionPayment::STATUS_PENDING)
                ->latest('id')
                ->cursorPaginate(25)
        );
    }

    /**
     * Start paying for a plan. Returns the Paystack checkout page to send the owner to.
     */
    public function checkout(StartCheckoutRequest $request, Business $business, StartCheckout $startCheckout): JsonResponse
    {
        try {
            $checkoutUrl = $startCheckout->handle($business, $request->plan(), $request->user());
        } catch (Throwable $exception) {
            Log::error('Could not start a Paystack checkout.', ['business' => $business->ulid, 'error' => $exception->getMessage()]);

            return $this->paystackUnavailable();
        }

        return response()->json(['data' => ['checkout_url' => $checkoutUrl]], 201);
    }

    /**
     * Switch plan from the next billing date.
     */
    public function changePlan(ChangePlanRequest $request, Business $business, ChangePlan $changePlan): SubscriptionResource
    {
        return new SubscriptionResource($changePlan->handle($request->subscription(), $request->plan(), $request->user()));
    }

    /**
     * Stop the subscription renewing. Needs the owner's password.
     */
    public function cancel(CancelSubscriptionRequest $request, Business $business, CancelSubscription $cancelSubscription): SubscriptionResource|JsonResponse
    {
        try {
            $subscription = $cancelSubscription->handle($request->subscription(), $request->user());
        } catch (Throwable $exception) {
            Log::error('Could not cancel a Paystack subscription.', ['business' => $business->ulid, 'error' => $exception->getMessage()]);

            return $this->paystackUnavailable();
        }

        return new SubscriptionResource($subscription);
    }

    /**
     * Turn a cancelled subscription back on before its paid month ends.
     */
    public function resume(Request $request, Business $business, ResumeSubscription $resumeSubscription): SubscriptionResource
    {
        $subscription = $this->subscriptionFor($business, fn (Subscription $subscription): bool => $subscription->canResume(), __('There’s no cancelled plan to resume.'));

        return new SubscriptionResource($resumeSubscription->handle($subscription, $request->user()));
    }

    /**
     * Get a Paystack page where the owner can change the card the subscription uses.
     */
    public function cardLink(Business $business, PaystackClient $paystack): JsonResponse
    {
        $subscription = $this->subscriptionFor($business, fn (Subscription $subscription): bool => $subscription->canUpdateCard(), __('There’s no card to update yet.'));

        try {
            $link = $paystack->subscriptionCardUpdateLink((string) $subscription->paystack_subscription_code);
        } catch (Throwable $exception) {
            Log::error('Could not get a Paystack card update link.', ['business' => $business->ulid, 'error' => $exception->getMessage()]);

            return $this->paystackUnavailable();
        }

        return response()->json(['data' => ['url' => $link]]);
    }

    /**
     * Get the subscription after checking the owner may change it and the action fits its state.
     *
     * @param  callable(Subscription): bool  $allowed
     */
    private function subscriptionFor(Business $business, callable $allowed, string $message): Subscription
    {
        Gate::authorize('manageBilling', $business);

        $subscription = $business->subscription()->sole();

        if (! $allowed($subscription)) {
            throw ValidationException::withMessages(['subscription' => $message]);
        }

        return $subscription;
    }

    private function paystackUnavailable(): JsonResponse
    {
        return response()->json(['message' => __('We couldn’t reach our payment provider. Please try again in a few minutes.')], 503);
    }
}
