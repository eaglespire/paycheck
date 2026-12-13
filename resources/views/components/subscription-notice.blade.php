@props(['business'])

{{--
    A banner at the top of every business page when the plan needs attention:
    a failed payment, or no plan at all. The owner gets a link to fix it;
    everyone else is told to ask the owner. A client covered by its
    accounting practice's plan never sees it.
--}}

@use('App\Enums\SubscriptionStatus')
@use('App\Models\Subscription')

@php
    $subscription = $business->subscription;
    $canManageBilling = auth()->user()?->can('manageBilling', $business) ?? false;
    $onBillingPage = request()->routeIs('businesses.billing');

    $notice = match (true) {
        $subscription === null, $business->isCoveredByPractice() => null,
        $subscription->status === SubscriptionStatus::PastDue && $subscription->hasAccess() => [
            'tone' => 'error',
            'message' => $canManageBilling
                ? __('We couldn’t take your last payment. Update your card by :date to keep full access.', ['date' => Subscription::formatDate($subscription->grace_ends_at)])
                : __('The last payment for :business failed. Ask the owner to update the card.', ['business' => $business->name]),
            'action' => __('Update payment'),
        ],
        ! $subscription->hasAccess() => [
            'tone' => 'warning',
            'message' => $canManageBilling
                ? __(':business is read-only: you can view and export everything, but not add anything new.', ['business' => $business->name])
                : ($business->practice
                    ? __(':business is read-only until :practice renews its plan or the owner chooses one.', ['business' => $business->name, 'practice' => $business->practice->name])
                    : __(':business is read-only until the owner chooses a plan.', ['business' => $business->name])),
            'action' => __('Choose a plan'),
        ],
        default => null,
    };
@endphp

@if ($notice && ! $onBillingPage)
    <div role="status" @class([
        'flex flex-col gap-3 rounded-xl px-4 py-3 text-sm ring-1 sm:flex-row sm:items-center sm:justify-between',
        'bg-red-50 text-red-800 ring-red-600/15 dark:bg-red-500/10 dark:text-red-200 dark:ring-red-400/20' => $notice['tone'] === 'error',
        'bg-amber-50 text-amber-900 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-200 dark:ring-amber-400/20' => $notice['tone'] === 'warning',
    ])>
        <p class="flex items-start gap-2.5">
            <x-icon :name="$notice['tone'] === 'error' ? 'exclamation-triangle' : 'lock-closed'" @class(['mt-px size-5', 'text-red-500' => $notice['tone'] === 'error', 'text-amber-600' => $notice['tone'] === 'warning']) />
            <span>{{ $notice['message'] }}</span>
        </p>
        @if ($canManageBilling)
            <a href="{{ route('businesses.billing', $business) }}" @class([
                'inline-flex h-8 shrink-0 items-center justify-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-white shadow-xs transition',
                'bg-red-600 hover:bg-red-700' => $notice['tone'] === 'error',
                'bg-amber-600 hover:bg-amber-700' => $notice['tone'] === 'warning',
            ])>
                {{ $notice['action'] }}
                <x-icon name="arrow-right" class="size-4" />
            </a>
        @endif
    </div>
@endif
