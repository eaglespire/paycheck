@props(['summary', 'link' => null])

{{--
    Turnover for a financial year against the small-company threshold, from a
    MoneySummary. The lighter striped strip is money in that isn't
    categorised yet: it could be income, but it isn't counted.
    Pass a link to show "See month by month" (the overview does).
--}}

@use('Illuminate\Support\Number')

@php
    /** @var \App\Services\Money\MoneySummary $summary */
    $naira = fn (int $kobo, int $precision = 0) => Number::currency($kobo / 100, 'NGN', 'en_NG', $precision);
    $short = fn (int $kobo) => '₦'.Number::abbreviate($kobo / 100, maxPrecision: 1);
    $percentUsed = $summary->percentUsed();
    $percentUncategorised = $summary->percentUncategorised();
    $near = $summary->isNearThreshold();
    $passed = $summary->hasPassedThreshold();
    $missing = $summary->missingMonths() + $summary->partialMonths();
@endphp

<section {{ $attributes->merge(['class' => 'relative isolate overflow-hidden rounded-2xl bg-brand-950 p-6 text-white shadow-sm sm:p-7 dark:ring-1 dark:ring-white/10']) }}>
    {{-- Decoration --}}
    <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
        <div class="absolute -top-24 -right-24 size-72 rounded-full bg-brand-500/25 blur-3xl"></div>
        <div class="absolute -bottom-32 left-1/4 size-72 rounded-full bg-brand-400/10 blur-3xl"></div>
        <div class="absolute inset-0 bg-[linear-gradient(to_right,rgb(255_255_255/0.04)_1px,transparent_1px),linear-gradient(to_bottom,rgb(255_255_255/0.04)_1px,transparent_1px)] bg-[size:2.5rem_2.5rem] [mask-image:linear-gradient(to_bottom_left,black,transparent_70%)]"></div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-sm font-medium text-brand-100/80">{{ $summary->tracksThreshold() ? __('Turnover this financial year') : __('Income this financial year') }}</h2>
        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-xs font-medium text-brand-50 ring-1 ring-white/15">
            <x-icon name="calendar" class="size-3.5" />
            {{ $summary->start->translatedFormat('M Y') }} – {{ $summary->end->translatedFormat('M Y') }}
        </span>
    </div>

    <div class="mt-4 flex flex-wrap items-baseline gap-x-3 gap-y-2">
        <p class="text-4xl font-semibold tracking-tight tabular-nums sm:text-[2.75rem]">{{ $naira($summary->turnoverKobo, 2) }}</p>
        @if ($passed)
            <span class="inline-flex items-center gap-1 rounded-full bg-rose-400/15 px-2 py-0.5 text-xs font-semibold text-rose-200 ring-1 ring-rose-300/30">
                <x-icon name="exclamation-triangle" class="size-3.5" />
                {{ __('Over the threshold') }}
            </span>
        @elseif ($near)
            <span class="inline-flex items-center gap-1 rounded-full bg-amber-300/15 px-2 py-0.5 text-xs font-semibold text-amber-200 ring-1 ring-amber-300/25">
                <x-icon name="exclamation-triangle" class="size-3.5" />
                {{ __('Getting close: :percent of the threshold', ['percent' => Number::percentage($percentUsed)]) }}
            </span>
        @elseif (! $summary->hasStatements)
            <span class="rounded-full bg-amber-300/15 px-2 py-0.5 text-xs font-semibold text-amber-200 ring-1 ring-amber-300/25">{{ __('No statements yet') }}</span>
        @endif
    </div>

    @if ($summary->tracksThreshold())
        <p class="mt-1 text-sm text-brand-100/70">
            {{ __('of the :threshold small-company threshold', ['threshold' => $naira($summary->thresholdKobo)]) }}
        </p>

        <div class="mt-6">
            <div
                class="flex h-2 gap-0.5 overflow-hidden rounded-full bg-white/10"
                role="img"
                aria-label="{{ __(':turnover counted of :threshold, plus :uncategorised not categorised yet', ['turnover' => $naira($summary->turnoverKobo), 'threshold' => $naira($summary->thresholdKobo), 'uncategorised' => $naira($summary->uncategorisedInKobo)]) }}"
            >
                @if ($percentUsed > 0)
                    <div @class([
                        'h-full shrink-0',
                        'bg-brand-300' => ! $near && ! $passed,
                        'bg-amber-300' => $near,
                        'bg-rose-300' => $passed,
                    ]) style="width: {{ max($percentUsed, 1) }}%"></div>
                @endif
                @if ($percentUncategorised > 0)
                    <div class="h-full shrink-0 bg-[repeating-linear-gradient(135deg,rgb(255_255_255/0.45)_0_3px,rgb(255_255_255/0.18)_3px_6px)]" style="width: {{ max($percentUncategorised, 1) }}%"></div>
                @endif
            </div>
            <div class="mt-2 flex justify-between text-xs font-medium text-brand-100/60 tabular-nums">
                <span>{{ $naira(0) }}</span>
                <span>{{ $short($summary->thresholdKobo) }}</span>
            </div>
        </div>
    @else
        <p class="mt-1 max-w-xl text-sm text-brand-100/70">{{ __('Professional services firms can’t claim the small-company exemption, so there’s no threshold to track. Your income across all accounts is still here for year end.') }}</p>
    @endif

    @if ($summary->uncategorisedInKobo > 0)
        <p class="mt-4 flex items-center gap-2 text-sm text-brand-100/80">
            <span class="size-2.5 shrink-0 rounded-sm bg-[repeating-linear-gradient(135deg,rgb(255_255_255/0.6)_0_2px,rgb(255_255_255/0.2)_2px_4px)]" aria-hidden="true"></span>
            {{ __(':amount of money in isn’t categorised yet. It could be income, so it isn’t counted until it’s filed.', ['amount' => $naira($summary->uncategorisedInKobo, 2)]) }}
        </p>
    @endif

    @if ($summary->tracksThreshold() && $summary->hasStatements && ! $passed)
        <div class="mt-5 rounded-xl bg-white/5 px-4 py-3 text-sm ring-1 ring-white/10">
            @if ($summary->projectedKobo !== null)
                <p class="font-medium text-white">
                    {{ __('At this rate, about :amount this financial year.', ['amount' => $short($summary->projectedKobo)]) }}
                    @if ($summary->passesThresholdIn)
                        <span class="text-amber-200">{{ __('You’d pass :threshold around :month.', ['threshold' => $short($summary->thresholdKobo), 'month' => $summary->passesThresholdIn->translatedFormat('F Y')]) }}</span>
                    @endif
                </p>
                <p class="mt-0.5 text-brand-100/60">{{ trans_choice('Based on the average of the :count month with statements for every account.|Based on the average of the :count months with statements for every account.', $summary->coveredMonths) }}</p>
            @else
                <p class="text-brand-100/80">{{ __('We’ll project the year once :needed months have statements for every account (:count so far).', ['needed' => \App\Services\Money\SummariseMoney::MonthsToProject, 'count' => $summary->coveredMonths]) }}</p>
            @endif
        </div>
    @endif

    <div class="mt-6 flex flex-wrap items-start justify-between gap-x-6 gap-y-3 border-t border-white/10 pt-5 text-sm text-brand-100/80">
        <p class="flex max-w-xl items-start gap-2.5">
            <x-icon name="information-circle" class="mt-px size-[1.1rem] shrink-0 text-brand-300" />
            <span>
                @if (! $summary->hasStatements)
                    {{ __('Upload bank statements and we’ll work this out, counting income only.') }}
                @elseif ($missing > 0)
                    {{ trans_choice(':count month is missing or only partly covered by a statement, so turnover may be understated.|:count months are missing or only partly covered by a statement, so turnover may be understated.', $missing) }}
                @else
                    {{ __('Worked out from your bank statements. Only income counts: not money moved between your accounts, loans or reversals.') }}
                @endif
            </span>
        </p>
        @if ($link)
            <a href="{{ $link }}" class="inline-flex shrink-0 items-center gap-1 font-semibold text-white hover:text-brand-200">
                {{ __('See month by month') }}
                <x-icon name="arrow-right" class="size-4" />
            </a>
        @endif
    </div>
</section>
