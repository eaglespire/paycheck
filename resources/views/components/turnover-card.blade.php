@props(['business', 'financialYear', 'thresholdKobo', 'turnoverKobo' => null])

{{--
    Turnover for the current financial year against the small-company threshold.
    $turnoverKobo is null until StatementIQ can work it out from bank statements.
--}}

@use('Illuminate\Support\Number')

@php
    [$yearStart, $yearEnd] = $financialYear;
    $isTracked = $turnoverKobo !== null;
    $canClaimExemption = $business->canClaimSmallCompanyExemption();
    $percentUsed = $isTracked && $thresholdKobo > 0 ? min(100, $turnoverKobo / $thresholdKobo * 100) : 0;
    $naira = fn (int $kobo, int $precision = 0) => Number::currency($kobo / 100, 'NGN', 'en_NG', $precision);
@endphp

<section {{ $attributes->merge(['class' => 'relative isolate overflow-hidden rounded-2xl bg-brand-950 p-6 text-white shadow-sm sm:p-7 dark:ring-1 dark:ring-white/10']) }}>
    {{-- Decoration --}}
    <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
        <div class="absolute -top-24 -right-24 size-72 rounded-full bg-brand-500/25 blur-3xl"></div>
        <div class="absolute -bottom-32 left-1/4 size-72 rounded-full bg-brand-400/10 blur-3xl"></div>
        <div class="absolute inset-0 bg-[linear-gradient(to_right,rgb(255_255_255/0.04)_1px,transparent_1px),linear-gradient(to_bottom,rgb(255_255_255/0.04)_1px,transparent_1px)] bg-[size:2.5rem_2.5rem] [mask-image:linear-gradient(to_bottom_left,black,transparent_70%)]"></div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-sm font-medium text-brand-100/80">{{ __('Turnover this financial year') }}</h2>
        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-xs font-medium text-brand-50 ring-1 ring-white/15">
            <x-icon name="calendar" class="size-3.5" />
            {{ $yearStart->translatedFormat('M Y') }} – {{ $yearEnd->translatedFormat('M Y') }}
        </span>
    </div>

    <div class="mt-4 flex flex-wrap items-baseline gap-x-3 gap-y-1">
        <p class="text-4xl font-semibold tracking-tight tabular-nums sm:text-[2.75rem]">{{ $naira($turnoverKobo ?? 0, 2) }}</p>
        @unless ($isTracked)
            <span class="rounded-full bg-amber-300/15 px-2 py-0.5 text-xs font-semibold text-amber-200 ring-1 ring-amber-300/25">{{ __('Not tracked yet') }}</span>
        @endunless
    </div>

    @if ($canClaimExemption)
        <p class="mt-1 text-sm text-brand-100/70">
            {{ __('of the :threshold small-company threshold', ['threshold' => $naira($thresholdKobo)]) }}
        </p>

        <div class="mt-6">
            <div class="h-2 overflow-hidden rounded-full bg-white/10" role="progressbar" aria-label="{{ __('Turnover against the small-company threshold') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($percentUsed) }}">
                <div @class([
                    'h-full rounded-full',
                    'bg-brand-300' => $percentUsed < 80,
                    'bg-amber-300' => $percentUsed >= 80,
                ]) style="width: {{ max($percentUsed, $isTracked ? 1 : 0) }}%"></div>
            </div>
            <div class="mt-2 flex justify-between text-xs font-medium text-brand-100/60 tabular-nums">
                <span>{{ $naira(0) }}</span>
                <span>₦{{ Number::abbreviate($thresholdKobo / 100) }}</span>
            </div>
        </div>
    @else
        <p class="mt-1 text-sm text-brand-100/70">{{ __('Professional services firms can’t claim the small-company exemption, so there’s no threshold to track.') }}</p>
    @endif

    <div class="mt-6 flex items-start gap-2.5 border-t border-white/10 pt-5 text-sm text-brand-100/80">
        <x-icon name="information-circle" class="mt-px size-[1.1rem] text-brand-300" />
        <p>
            @if ($isTracked)
                {{ __('Worked out from the bank statements you’ve uploaded. Only income counts, not transfers or loans.') }}
            @else
                {{ __('Once Statements launches, we’ll work this out from your bank statements, counting income only, not transfers or loans.') }}
            @endif
        </p>
    </div>
</section>
