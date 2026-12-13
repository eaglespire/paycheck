@use('App\Enums\SubscriptionPlan')
@use('App\Enums\SubscriptionStatus')
@use('App\Models\Subscription')
@use('App\Models\SubscriptionPayment')

@php
    $status = $subscription->status;
    $hasPaidTimeLeft = $subscription->hasPaidTimeLeft();
    $isOnPaidPlan = $subscription->plan !== null && in_array($status, [SubscriptionStatus::Active, SubscriptionStatus::PastDue], true)
        || ($status === SubscriptionStatus::Cancelled && $hasPaidTimeLeft);
    $periodEnds = Subscription::formatDate($subscription->current_period_ends_at);
    $notice = session('billingNotice');
    $isCoveredByPractice = $business->isCoveredByPractice();
    $isCoveredOnly = $isCoveredByPractice && ! $subscription->hasAccess();

    $trialDays = config()->integer('billing.trial_days');
    $trialDaysLeft = $subscription->trialDaysLeft();

    $urls = [
        'checkout' => route('api.v1.businesses.subscription.checkout', $business),
        'changePlan' => route('api.v1.businesses.subscription.change-plan', $business),
        'cancel' => route('api.v1.businesses.subscription.cancel', $business),
        'resume' => route('api.v1.businesses.subscription.resume', $business),
        'cardLink' => route('api.v1.businesses.subscription.card-link', $business),
    ];

    $subtleButton = 'inline-flex h-9 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-gray-600 dark:text-gray-300 transition hover:bg-gray-100 dark:hover:bg-white/10 hover:text-gray-950 dark:hover:text-white disabled:opacity-60';
    $secondaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-white dark:bg-gray-900 px-4 text-sm font-semibold text-gray-700 dark:text-gray-200 shadow-xs ring-1 ring-gray-300 dark:ring-white/15 transition hover:bg-gray-50 dark:hover:bg-white/5 disabled:opacity-60';
    $primaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 dark:bg-brand-600 px-4 text-sm font-semibold text-white shadow-[inset_0_1px_0_0_rgb(255_255_255/0.14),0_1px_2px_0_rgb(0_0_0/0.1)] ring-1 ring-brand-800 dark:ring-brand-500 transition hover:bg-brand-800 dark:hover:bg-brand-500 disabled:opacity-60';
    $dangerButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-red-600 px-4 text-sm font-semibold text-white shadow-xs transition hover:bg-red-700 disabled:opacity-60';

    $badge = match (true) {
        $status === SubscriptionStatus::Trialing => ['label' => __('Free trial'), 'classes' => 'bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-400 ring-brand-600/20 dark:ring-brand-400/20', 'dot' => 'bg-brand-500'],
        $status === SubscriptionStatus::Active => ['label' => __('Active'), 'classes' => 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 ring-emerald-600/20 dark:ring-emerald-400/20', 'dot' => 'bg-emerald-500'],
        $status === SubscriptionStatus::PastDue => ['label' => __('Payment failed'), 'classes' => 'bg-red-50 dark:bg-red-500/10 text-red-700 dark:text-red-300 ring-red-600/20 dark:ring-red-400/20', 'dot' => 'bg-red-500'],
        $status === SubscriptionStatus::Cancelled && $hasPaidTimeLeft => ['label' => __('Cancelled'), 'classes' => 'bg-gray-100 dark:bg-white/10 text-gray-700 dark:text-gray-200 ring-gray-300 dark:ring-white/15', 'dot' => 'bg-gray-400'],
        $isCoveredOnly => ['label' => __('Paid by your accountant'), 'classes' => 'bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-400 ring-brand-600/20 dark:ring-brand-400/20', 'dot' => 'bg-brand-500'],
        default => ['label' => __('No plan'), 'classes' => 'bg-amber-50 dark:bg-amber-500/10 text-amber-800 dark:text-amber-200 ring-amber-600/20 dark:ring-amber-400/20', 'dot' => 'bg-amber-500'],
    };
@endphp

<x-layouts.app :title="__('Billing')" :business="$business" :eyebrow="$business->name">
    <x-slot:description>
        {{ __('Your plan, payment card and receipts. Only you, the owner, can see this page.') }}
    </x-slot:description>

    <div x-data="{ cancelling: false }" @keydown.escape.window="cancelling = false" class="flex flex-col gap-8">
        @if (is_array($notice))
            <div role="status" @class([
                'flex items-start gap-3 rounded-xl px-4 py-3.5 text-sm ring-1',
                'bg-red-50 dark:bg-red-500/10 text-red-800 dark:text-red-300 ring-red-600/15 dark:ring-red-400/20' => $notice['tone'] === 'error',
                'bg-sky-50 dark:bg-sky-500/10 text-sky-800 dark:text-sky-300 ring-sky-600/15 dark:ring-sky-400/20' => $notice['tone'] !== 'error',
            ])>
                <x-icon :name="$notice['tone'] === 'error' ? 'exclamation-circle' : 'clock'" @class(['mt-px size-5', 'text-red-500 dark:text-red-400' => $notice['tone'] === 'error', 'text-sky-500' => $notice['tone'] !== 'error']) />
                <p>{{ $notice['message'] }}</p>
            </div>
        @endif

        @if ($isCoveredByPractice && ! $isCoveredOnly)
            <div role="status" class="flex items-start gap-3 rounded-xl bg-brand-50 dark:bg-brand-500/10 px-4 py-3.5 text-sm text-brand-900 dark:text-brand-200 ring-1 ring-brand-600/15 dark:ring-brand-400/20">
                <x-icon name="briefcase" class="mt-px size-5 text-brand-600 dark:text-brand-400" />
                <p>
                    <span class="font-semibold">{{ __(':practice also pays for this business.', ['practice' => $business->practice->name]) }}</span>
                    {{ __('You don’t need your own plan while they keep your books, so you could cancel it below.') }}
                </p>
            </div>
        @endif

        {{-- Current plan --}}
        <section class="overflow-hidden rounded-2xl bg-white dark:bg-gray-900 shadow-xs ring-1 ring-gray-200 dark:ring-white/10" aria-labelledby="current-plan">
            <div class="flex flex-col gap-5 p-5 sm:p-6 md:flex-row md:items-start md:justify-between">
                <div class="flex min-w-0 items-start gap-4">
                    <span @class([
                        'grid size-12 shrink-0 place-items-center rounded-xl ring-1',
                        'bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 ring-red-100 dark:ring-red-400/20' => $status === SubscriptionStatus::PastDue,
                        'bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400 ring-amber-100 dark:ring-amber-400/20' => ! $isOnPaidPlan && $status !== SubscriptionStatus::Trialing && ! $isCoveredOnly,
                        'bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-400 ring-brand-600/15 dark:ring-brand-400/20' => $isOnPaidPlan && $status !== SubscriptionStatus::PastDue || $status === SubscriptionStatus::Trialing || $isCoveredOnly,
                    ])>
                        <x-icon :name="match (true) {
                            $status === SubscriptionStatus::Trialing => 'sparkles',
                            $status === SubscriptionStatus::PastDue => 'exclamation-triangle',
                            $isOnPaidPlan => 'credit-card',
                            $isCoveredOnly => 'briefcase',
                            default => 'lock-closed',
                        }" class="size-6" />
                    </span>

                    <div class="flex min-w-0 flex-col gap-1.5">
                        <span class="inline-flex w-fit items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $badge['classes'] }}">
                            <span class="size-1.5 rounded-full {{ $badge['dot'] }}"></span>
                            {{ $badge['label'] }}
                        </span>

                        <h2 id="current-plan" class="text-lg font-semibold tracking-tight text-gray-950 dark:text-white">
                            @switch(true)
                                @case($status === SubscriptionStatus::Trialing)
                                    {{ trans_choice(':count day left in your free trial|:count days left in your free trial', $trialDaysLeft ?? 0) }}
                                    @break
                                @case($status === SubscriptionStatus::PastDue)
                                    {{ __('We couldn’t charge your card') }}
                                    @break
                                @case($isOnPaidPlan)
                                    {{ __(':plan plan', ['plan' => $subscription->plan->label()]) }}
                                    @break
                                @case($isCoveredOnly)
                                    {{ __('Covered by :practice', ['practice' => $business->practice->name]) }}
                                    @break
                                @default
                                    {{ __('No active plan') }}
                            @endswitch
                        </h2>

                        <p class="max-w-xl text-sm leading-relaxed text-gray-500 dark:text-gray-400">
                            @switch(true)
                                @case($status === SubscriptionStatus::Trialing)
                                    {{ __('Your trial ends on :date. Choose a plan any time: your first paid month starts when the trial ends, so you don’t lose any free days.', ['date' => Subscription::formatDate($subscription->trial_ends_at)]) }}
                                    @break
                                @case($status === SubscriptionStatus::PastDue)
                                    {{ __('You keep full access until :date while Paystack tries again. Update your card, or pay now with another one.', ['date' => Subscription::formatDate($subscription->grace_ends_at)]) }}
                                    @break
                                @case($status === SubscriptionStatus::Active && $subscription->next_plan !== null)
                                    {{ __('Switching to the :plan plan on :date.', ['plan' => $subscription->next_plan->label(), 'date' => $periodEnds]) }}
                                    @break
                                @case($status === SubscriptionStatus::Active)
                                    {{ __(':amount a month. Your next payment is on :date.', ['amount' => $subscription->plan->formattedCharge(), 'date' => $periodEnds]) }}
                                    @break
                                @case($status === SubscriptionStatus::Cancelled && $hasPaidTimeLeft)
                                    {{ __('You keep full access until :date. After that, you can still view and export everything.', ['date' => $periodEnds]) }}
                                    @break
                                @case($isCoveredOnly)
                                    {{ __('Your accounting firm pays for :business while they keep your books, so everyone here has full access. If you’d rather pay for Paycheck yourself, choose a plan below.', ['business' => $business->name]) }}
                                    @break
                                @default
                                    {{ __('You can view and export everything in :business, but not add anything new. Choose a plan to pick up where you left off.', ['business' => $business->name]) }}
                            @endswitch
                        </p>

                        @if ($status === SubscriptionStatus::Trialing && $trialDaysLeft !== null)
                            <div class="mt-2 flex max-w-xs items-center gap-3">
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $trialDays }}" aria-valuenow="{{ $trialDays - $trialDaysLeft }}" aria-label="{{ __('Trial days used') }}">
                                    <div class="h-full rounded-full bg-brand-600" style="width: {{ min(100, max(4, round(($trialDays - $trialDaysLeft) / max(1, $trialDays) * 100))) }}%"></div>
                                </div>
                                <span class="text-xs font-medium text-gray-500 dark:text-gray-400 tabular-nums">{{ __(':used of :total days', ['used' => $trialDays - $trialDaysLeft, 'total' => $trialDays]) }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2 md:justify-end">
                    @if ($subscription->canUpdateCard())
                        <div x-data="apiAction({ url: @js($urls['cardLink']), redirectFrom: 'url' })" class="flex flex-col items-end">
                            <button type="button" @click="run()" :disabled="busy" class="{{ $status === SubscriptionStatus::PastDue ? $primaryButton : $secondaryButton }}">
                                <x-icon name="credit-card" class="size-4" />
                                <span x-text="busy ? @js(__('Opening Paystack…')) : @js(__('Update card'))">{{ __('Update card') }}</span>
                            </button>
                            <p x-cloak x-show="error" x-text="error" class="mt-1.5 max-w-60 text-right text-sm text-red-600 dark:text-red-400" role="alert"></p>
                        </div>
                    @endif

                    @if ($subscription->canResume())
                        <div x-data="apiAction({ url: @js($urls['resume']), flash: @js(__('Your subscription will renew on :date.', ['date' => $periodEnds])) })" class="flex flex-col items-end">
                            <button type="button" @click="run()" :disabled="busy" class="{{ $primaryButton }}">
                                <x-icon name="arrow-path" class="size-4" x-bind:class="busy && 'animate-spin'" />
                                {{ __('Resume subscription') }}
                            </button>
                            <p x-cloak x-show="error" x-text="error" class="mt-1.5 max-w-60 text-right text-sm text-red-600 dark:text-red-400" role="alert"></p>
                        </div>
                    @endif

                    @if ($status === SubscriptionStatus::Active && $subscription->next_plan !== null && $subscription->canChangePlan())
                        <div x-data="apiAction({ url: @js($urls['changePlan']), flash: @js(__('You’ll stay on the :plan plan.', ['plan' => $subscription->plan->label()])) })" class="flex flex-col items-end">
                            <button type="button" @click="run({ plan: @js($subscription->plan->value) })" :disabled="busy" class="{{ $secondaryButton }}">
                                {{ __('Keep :plan plan', ['plan' => $subscription->plan->label()]) }}
                            </button>
                            <p x-cloak x-show="error" x-text="error" class="mt-1.5 max-w-60 text-right text-sm text-red-600 dark:text-red-400" role="alert"></p>
                        </div>
                    @endif
                </div>
            </div>

            @if ($isOnPaidPlan)
                <dl class="grid divide-gray-100 dark:divide-white/5 border-t border-gray-100 dark:border-white/10 bg-gray-50/50 dark:bg-white/[0.03] sm:grid-cols-3 sm:divide-x max-sm:divide-y">
                    <div class="flex flex-col gap-1 px-5 py-4 sm:px-6">
                        <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Plan') }}</dt>
                        <dd class="text-sm font-semibold text-gray-950 dark:text-white">
                            {{ $subscription->plan->label() }}
                            <span class="font-normal text-gray-500 dark:text-gray-400">· {{ __(':amount/month', ['amount' => $subscription->plan->formattedCharge()]) }}</span>
                        </dd>
                    </div>
                    <div class="flex flex-col gap-1 px-5 py-4 sm:px-6">
                        <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $status === SubscriptionStatus::Active ? __('Next payment') : __('Paid until') }}</dt>
                        <dd class="text-sm font-semibold text-gray-950 dark:text-white">{{ $periodEnds }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 px-5 py-4 sm:px-6">
                        <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Card') }}</dt>
                        <dd class="flex items-center gap-2 text-sm font-semibold text-gray-950 dark:text-white">
                            @if ($subscription->cardLabel())
                                <x-icon name="credit-card" class="size-4 text-gray-400 dark:text-gray-500" />
                                {{ $subscription->cardLabel() }}
                                @if ($subscription->card_expires)
                                    <span class="font-normal text-gray-500 dark:text-gray-400">· {{ __('expires :date', ['date' => $subscription->card_expires]) }}</span>
                                @endif
                            @else
                                <span class="font-normal text-gray-500 dark:text-gray-400">{{ __('No card on file') }}</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            @endif
        </section>

        {{-- Plans --}}
        <section class="flex flex-col gap-4" aria-labelledby="plans">
            <div class="flex flex-col gap-1">
                <h2 id="plans" class="text-base font-semibold text-gray-950 dark:text-white">{{ $isOnPaidPlan ? __('Change plan') : __('Choose a plan') }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ $subscription->canChangePlan()
                        ? __('A new plan starts on your next billing date, :date. Nothing is charged today.', ['date' => $periodEnds])
                        : __('Prices are per month, paid by card through Paystack. Cancel any time.') }}
                </p>
            </div>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                @foreach ($plans as $plan)
                    @php
                        $isAvailable = $plan->isAvailable();
                        $isFeatured = $plan === SubscriptionPlan::Business;
                        $isCurrent = $isOnPaidPlan && $subscription->plan === $plan;
                        $isNext = $subscription->next_plan === $plan;
                    @endphp

                    <div @class([
                        'relative flex flex-col gap-5 rounded-2xl bg-white dark:bg-gray-900 p-5 shadow-xs',
                        'ring-2 ring-brand-600' => $isAvailable && ($isCurrent || (! $isOnPaidPlan && $isFeatured)),
                        'ring-1 ring-gray-200 dark:ring-white/10' => ! ($isAvailable && ($isCurrent || (! $isOnPaidPlan && $isFeatured))),
                        'opacity-70' => ! $isAvailable,
                    ])>
                        <div class="flex flex-col gap-1">
                            <div class="flex min-h-6 items-center justify-between gap-3">
                                <h3 class="text-base font-semibold text-gray-950 dark:text-white">{{ $plan->label() }}</h3>

                                @if (! $isAvailable)
                                    <span class="shrink-0 rounded-full bg-gray-100 dark:bg-white/10 px-2 py-0.5 text-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('Coming soon') }}</span>
                                @elseif ($isCurrent)
                                    <span class="shrink-0 rounded-full bg-brand-50 dark:bg-brand-500/10 px-2 py-0.5 text-xs font-semibold text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/20 dark:ring-brand-400/20">{{ __('Current') }}</span>
                                @elseif ($isNext)
                                    <span class="shrink-0 rounded-full bg-sky-50 dark:bg-sky-500/10 px-2 py-0.5 text-xs font-semibold text-sky-700 dark:text-sky-300 ring-1 ring-sky-600/20 dark:ring-sky-400/20">{{ __('Next') }}</span>
                                @elseif (! $isOnPaidPlan && $isFeatured)
                                    <span class="shrink-0 rounded-full bg-brand-700 dark:bg-brand-600 px-2 py-0.5 text-xs font-semibold text-white">{{ __('Popular') }}</span>
                                @endif
                            </div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $plan->description() }}</p>
                        </div>

                        <p class="flex items-baseline gap-1">
                            <span class="text-3xl font-semibold tracking-tight text-gray-950 dark:text-white tabular-nums">{{ $plan->formattedCharge() }}</span>
                            <span class="text-sm text-gray-500 dark:text-gray-400">{{ __('/month') }}</span>
                        </p>

                        <ul class="flex flex-1 flex-col gap-2.5">
                            @foreach ($plan->features() as $feature)
                                <li class="flex items-start gap-2.5 text-sm text-gray-700 dark:text-gray-200">
                                    <x-icon name="check" @class(['mt-0.5 size-4!', 'text-brand-600 dark:text-brand-400' => $isAvailable, 'text-gray-400 dark:text-gray-500' => ! $isAvailable]) stroke-width="2.25" />
                                    <span>{{ $feature }}</span>
                                </li>
                            @endforeach
                        </ul>

                        @if ($isAvailable)
                            <div class="flex flex-col gap-1.5">
                                @if ($subscription->canCheckOut())
                                    <div x-data="apiAction({ url: @js($urls['checkout']), redirectFrom: 'checkout_url' })">
                                        <button type="button" @click="run({ plan: @js($plan->value) })" :disabled="busy" class="{{ $isFeatured || $isCurrent ? $primaryButton : $secondaryButton }} w-full">
                                            <span x-show="! busy">
                                                {{ $status === SubscriptionStatus::PastDue && $subscription->plan === $plan
                                                    ? __('Pay now with another card')
                                                    : __('Choose :plan', ['plan' => $plan->label()]) }}
                                            </span>
                                            <span x-cloak x-show="busy">{{ __('Opening Paystack…') }}</span>
                                        </button>
                                        <p x-cloak x-show="error" x-text="error" class="mt-1.5 text-sm text-red-600 dark:text-red-400" role="alert"></p>
                                    </div>
                                @elseif ($subscription->canChangePlan() && ! $isNext && ! $isCurrent)
                                    <div x-data="apiAction({ url: @js($urls['changePlan']), confirm: true, flash: @js(__('You’ll switch to the :plan plan on :date.', ['plan' => $plan->label(), 'date' => $periodEnds])) })">
                                        <button type="button" x-show="! confirming" @click="run()" class="{{ $secondaryButton }} w-full">
                                            {{ __('Switch to :plan', ['plan' => $plan->label()]) }}
                                        </button>
                                        <template x-if="confirming">
                                            <div class="flex flex-col gap-2 rounded-xl bg-gray-50 dark:bg-white/5 p-3 ring-1 ring-gray-200 dark:ring-white/10">
                                                <p class="text-sm text-gray-700 dark:text-gray-200">{{ __('Switch on :date, then pay :amount a month?', ['date' => $periodEnds, 'amount' => $plan->formattedCharge()]) }}</p>
                                                <div class="flex gap-2">
                                                    <button type="button" @click="cancel()" class="{{ $subtleButton }} flex-1 justify-center">{{ __('Not now') }}</button>
                                                    <button type="button" @click="run({ plan: @js($plan->value) })" :disabled="busy" class="{{ $primaryButton }} h-9! flex-1">{{ __('Switch') }}</button>
                                                </div>
                                            </div>
                                        </template>
                                        <p x-cloak x-show="error" x-text="error" class="mt-1.5 text-sm text-red-600 dark:text-red-400" role="alert"></p>
                                    </div>
                                @elseif ($isCurrent)
                                    <p class="flex h-10 items-center justify-center gap-1.5 rounded-lg bg-gray-50 dark:bg-white/5 text-sm font-semibold text-gray-500 dark:text-gray-400 ring-1 ring-gray-200 dark:ring-white/10">
                                        <x-icon name="check" class="size-4" stroke-width="2" />
                                        {{ __('Your plan') }}
                                    </p>
                                @elseif ($isNext)
                                    <p class="flex h-10 items-center justify-center rounded-lg bg-sky-50 dark:bg-sky-500/10 text-sm font-semibold text-sky-700 dark:text-sky-300 ring-1 ring-sky-600/15 dark:ring-sky-400/20">{{ __('Starts :date', ['date' => $periodEnds]) }}</p>
                                @else
                                    <p class="flex min-h-10 items-center justify-center rounded-lg bg-gray-50 dark:bg-white/5 px-3 text-center text-sm text-gray-500 dark:text-gray-400 ring-1 ring-gray-200 dark:ring-white/10">{{ __('Resume to switch plans') }}</p>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <p class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                <x-icon name="lock-closed" class="size-3.5! text-gray-400 dark:text-gray-500" />
                {{ __('Payments are handled by Paystack. We only keep your card’s brand, last four digits and expiry date.') }}
            </p>
        </section>

        {{-- Payments --}}
        <section class="overflow-hidden rounded-2xl bg-white dark:bg-gray-900 shadow-xs ring-1 ring-gray-200 dark:ring-white/10" aria-labelledby="payments">
            <div class="flex items-center justify-between gap-3 border-b border-gray-100 dark:border-white/10 px-5 py-4">
                <h2 id="payments" class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Payments') }}</h2>
            </div>

            @if ($payments->isEmpty())
                <div class="flex flex-col items-center gap-3 px-5 py-12 text-center">
                    <span class="grid size-12 place-items-center rounded-full bg-gray-50 dark:bg-white/5 text-gray-400 dark:text-gray-500 ring-1 ring-gray-200 dark:ring-white/10">
                        <x-icon name="banknotes" />
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('No payments yet') }}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Your receipts will show here once you choose a plan.') }}</p>
                    </div>
                </div>
            @else
                <div class="hidden grid-cols-[9rem_minmax(0,1fr)_10rem_8rem_7rem] gap-4 border-b border-gray-100 dark:border-white/10 bg-gray-50/60 dark:bg-white/[0.03] px-5 py-2.5 text-xs font-medium text-gray-500 dark:text-gray-400 md:grid">
                    <span>{{ __('Date') }}</span>
                    <span>{{ __('Description') }}</span>
                    <span>{{ __('Card') }}</span>
                    <span class="text-right">{{ __('Amount') }}</span>
                    <span class="text-right">{{ __('Status') }}</span>
                </div>

                <ul class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($payments as $payment)
                        <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1 px-5 py-3.5 md:grid-cols-[9rem_minmax(0,1fr)_10rem_8rem_7rem]">
                            <p class="text-sm text-gray-700 dark:text-gray-200 max-md:order-3">{{ Subscription::formatDate($payment->paid_at ?? $payment->created_at) }}</p>
                            <div class="min-w-0 max-md:order-1">
                                <p class="truncate text-sm font-semibold text-gray-950 dark:text-white">
                                    {{ __(':plan plan', ['plan' => $payment->plan->label()]) }}
                                    <span class="font-normal text-gray-500 dark:text-gray-400">· {{ $payment->purpose === SubscriptionPayment::PURPOSE_RENEWAL ? __('Monthly renewal') : __('First month') }}</span>
                                </p>
                                <p class="truncate font-mono text-xs text-gray-400 dark:text-gray-500">{{ $payment->reference }}</p>
                            </div>
                            <p class="hidden text-sm text-gray-700 dark:text-gray-200 md:block">{{ $payment->card_last4 ? trim(ucfirst((string) $payment->card_brand).' ··'.$payment->card_last4) : '—' }}</p>
                            <p class="text-right text-sm font-semibold text-gray-950 dark:text-white tabular-nums max-md:order-2">{{ SubscriptionPlan::formatKobo($payment->amount_kobo) }}</p>
                            <div class="flex justify-end max-md:order-4">
                                @if ($payment->isPaid())
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 dark:bg-emerald-500/10 px-2 py-0.5 text-xs font-semibold text-emerald-700 dark:text-emerald-400 ring-1 ring-emerald-600/20 dark:ring-emerald-400/20">
                                        <x-icon name="check" class="size-3!" stroke-width="3" />
                                        {{ __('Paid') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-red-50 dark:bg-red-500/10 px-2 py-0.5 text-xs font-semibold text-red-700 dark:text-red-300 ring-1 ring-red-600/20 dark:ring-red-400/20">{{ __('Failed') }}</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Cancel --}}
        @if ($subscription->canCancel())
            <section class="flex flex-col gap-4 rounded-2xl bg-white dark:bg-gray-900 p-5 shadow-xs ring-1 ring-gray-200 dark:ring-white/10 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div class="flex flex-col gap-1">
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Cancel subscription') }}</h2>
                    <p class="max-w-xl text-sm text-gray-500 dark:text-gray-400">{{ __('Stop future payments. You keep full access until the end of the month you’ve paid for.') }}</p>
                </div>
                <button type="button" @click="cancelling = true" class="{{ $secondaryButton }} shrink-0 hover:text-red-600!">{{ __('Cancel subscription') }}</button>
            </section>

            <x-dialog show="cancelling" :label="__('Cancel subscription')">
                <form
                    x-data="apiForm({
                        url: @js($urls['cancel']),
                        fields: { password: '' },
                        flash: @js(__('Subscription cancelled. You keep full access until :date.', ['date' => $periodEnds])),
                    })"
                    x-init="$watch('cancelling', (open) => open ? $nextTick(() => $refs.cancelPassword.focus()) : (form.password = '', errors = {}, message = ''))"
                    @submit.prevent="submit"
                    novalidate
                >
                    <div class="flex flex-col gap-5 p-6">
                        <div class="flex items-start gap-4">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 ring-1 ring-red-100 dark:ring-red-400/20">
                                <x-icon name="credit-card" class="size-5" />
                            </span>
                            <div class="flex flex-col gap-1">
                                <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Cancel your subscription?') }}</h2>
                                <p class="text-sm leading-relaxed text-gray-500 dark:text-gray-400">
                                    {{ $status === SubscriptionStatus::PastDue
                                        ? __('Paystack will stop trying your card, and :business becomes read-only straight away. You can still view and export everything.', ['business' => $business->name])
                                        : __('You won’t be charged again. :business keeps full access until :date, then becomes read-only. You can still view and export everything.', ['business' => $business->name, 'date' => $periodEnds]) }}
                                </p>
                            </div>
                        </div>

                        <x-form.input name="password" type="password" model="form.password" :label="__('Enter your password to confirm')" autocomplete="current-password" x-ref="cancelPassword" />
                        <p x-cloak x-show="message" x-text="message" class="-mt-3 text-sm text-red-600 dark:text-red-400" role="alert"></p>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-gray-100 dark:border-white/10 bg-gray-50/70 dark:bg-white/[0.03] px-6 py-4 sm:flex-row sm:justify-end">
                        <button type="button" @click="cancelling = false" class="{{ $secondaryButton }}">{{ __('Keep subscription') }}</button>
                        <button type="submit" :disabled="submitting" class="{{ $dangerButton }}">
                            <span x-text="submitting ? @js(__('Cancelling…')) : @js(__('Cancel subscription'))">{{ __('Cancel subscription') }}</span>
                        </button>
                    </div>
                </form>
            </x-dialog>
        @endif
    </div>
</x-layouts.app>
