<?php

namespace App\Http\Controllers\Web;

use App\Enums\SubscriptionPlan;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\SubscriptionPayment;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class BillingController extends Controller
{
    /**
     * Show the business's plan, card and payments. Owner only.
     */
    public function __invoke(Business $business): View
    {
        Gate::authorize('manageBilling', $business);

        return view('businesses.billing', [
            'business' => $business,
            'subscription' => $business->subscription()->sole(),
            'plans' => SubscriptionPlan::cases(),
            'payments' => $business->subscriptionPayments()
                ->where('status', '!=', SubscriptionPayment::STATUS_PENDING)
                ->latest('id')
                ->limit(24)
                ->get(),
        ]);
    }
}
