@props(['business'])

{{-- A small card in the sidebar counting down the free trial. Hidden when an accounting practice's plan covers the business. --}}

@use('App\Enums\SubscriptionStatus')

@php
    $subscription = $business->subscription;
    $daysLeft = $subscription?->trialDaysLeft();
    $trialDays = config()->integer('billing.trial_days');
    $canManageBilling = auth()->user()?->can('manageBilling', $business) ?? false;
@endphp

@if ($subscription?->status === SubscriptionStatus::Trialing && $subscription->hasAccess() && $daysLeft !== null && ! $business->isCoveredByPractice())
    <div {{ $attributes->merge(['class' => 'flex flex-col gap-2.5 rounded-xl bg-white p-3.5 shadow-xs ring-1 ring-gray-200/80 dark:bg-white/5 dark:ring-white/10']) }}>
        <div class="flex items-center justify-between gap-2">
            <p class="flex items-center gap-1.5 text-xs font-semibold text-gray-950 dark:text-white">
                <x-icon name="sparkles" class="size-4! text-brand-600" />
                {{ __('Free trial') }}
            </p>
            <p class="text-xs font-medium text-gray-500 tabular-nums dark:text-gray-400">{{ trans_choice(':count day left|:count days left', $daysLeft) }}</p>
        </div>
        <div class="h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
            <div @class(['h-full rounded-full', 'bg-brand-600' => $daysLeft > 3, 'bg-amber-500' => $daysLeft <= 3]) style="width: {{ min(100, max(4, round(($trialDays - $daysLeft) / max(1, $trialDays) * 100))) }}%"></div>
        </div>
        @if ($canManageBilling)
            <a href="{{ route('businesses.billing', $business) }}" class="text-xs font-semibold text-brand-700 hover:text-brand-800 dark:text-brand-400 dark:hover:text-brand-300">{{ __('Choose a plan') }} →</a>
        @endif
    </div>
@endif
