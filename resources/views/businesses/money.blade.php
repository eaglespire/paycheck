@use('Illuminate\Support\Number')

@php
    /** @var \App\Services\Money\MoneySummary $summary */
    $naira = fn (int $kobo, int $precision = 2) => Number::currency($kobo / 100, 'NGN', 'en_NG', $precision);
    $compact = fn (int $kobo) => $kobo === 0 ? '0' : Number::abbreviate($kobo / 100, maxPrecision: 1);
    $secondaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-white dark:bg-gray-900 px-4 text-sm font-semibold text-gray-700 dark:text-gray-200 shadow-xs ring-1 ring-gray-300 dark:ring-white/15 transition hover:bg-gray-50 dark:hover:bg-white/5';
    $primaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 dark:bg-brand-600 px-4 text-sm font-semibold text-white shadow-[inset_0_1px_0_0_rgb(255_255_255/0.14),0_1px_2px_0_rgb(0_0_0/0.1)] ring-1 ring-brand-800 dark:ring-brand-500 transition hover:bg-brand-800 dark:hover:bg-brand-500';
    $stripes = 'bg-[repeating-linear-gradient(135deg,var(--color-brand-300)_0_3px,var(--color-brand-100)_3px_6px)] dark:bg-[repeating-linear-gradient(135deg,var(--color-brand-700)_0_3px,var(--color-brand-900)_3px_6px)]';

    $yearTotals = $summary->totals();
    $totals = ['income' => $yearTotals['incomeKobo'], 'spending' => $yearTotals['spendingKobo'], 'moved' => $yearTotals['movedKobo'], 'uncategorised' => $yearTotals['uncategorisedInKobo']];

    // The chart's scale: a round step so the gridlines land on clean amounts.
    $tallest = max(0, ...array_map(fn (array $month) => $month['incomeKobo'] + $month['uncategorisedInKobo'], $summary->months));
    $step = 0;
    if ($tallest > 0) {
        $rough = $tallest / 4;
        $magnitude = 10 ** floor(log10($rough));
        $step = (int) (collect([1, 2, 2.5, 5, 10])->first(fn ($nice) => $nice * $magnitude >= $rough) * $magnitude);
    }
    $top = $step > 0 ? (int) (ceil($tallest / $step) * $step) : 0;
    $ticks = $step > 0 ? range($top, 0, -$step) : [];
    $height = fn (int $kobo) => $top > 0 ? round($kobo / $top * 100, 2) : 0;

    $gaps = $summary->missingMonths() + $summary->partialMonths();
    $uploadUrl = fn (?string $account = null) => route('businesses.statements', array_filter([$business, 'upload' => 1, 'account' => $account]));
@endphp

<x-layouts.app :title="__('Money')" :business="$business" :eyebrow="$business->name">
    <x-slot:description>
        {{ __('Income across all your accounts, worked out from your bank statements.') }}
    </x-slot:description>

    <x-slot:actions>
        @if (count($summary->years) > 1)
            <div class="relative w-full sm:w-auto">
                <label for="year" class="sr-only">{{ __('Financial year') }}</label>
                <select
                    id="year"
                    x-data
                    @change="window.location = $event.target.value"
                    class="h-10 w-full appearance-none rounded-lg border-0 bg-white py-0 pr-9 pl-3.5 text-sm font-semibold text-gray-700 shadow-xs ring-1 ring-gray-300 focus:ring-2 focus:ring-brand-600 focus:outline-none dark:bg-gray-900 dark:text-gray-200 dark:ring-white/15"
                >
                    @foreach ($summary->years as $year)
                        @php
                            [$from, $to] = $business->financialYear(\Carbon\CarbonImmutable::create($year, $business->financial_year_start_month, 1));
                        @endphp
                        <option value="{{ route('businesses.money', [$business, 'year' => $year]) }}" @selected($year === $summary->year())>
                            {{ $from->translatedFormat('M Y') }} – {{ $to->translatedFormat('M Y') }}
                        </option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-gray-400" />
            </div>
        @endif
        <a href="{{ $uploadUrl() }}" class="{{ $secondaryButton }} w-full sm:w-auto">
            <x-icon name="arrow-up-tray" class="size-4 text-gray-500 dark:text-gray-400" />
            {{ __('Upload statement') }}
        </a>
        @if ($summary->hasStatements)
            <a href="{{ route('businesses.money.export', [$business, 'year' => $summary->year()]) }}" class="{{ $primaryButton }} w-full sm:w-auto" title="{{ __('An Excel file with the summary, totals by category, every row, transfers between your accounts and missing statements') }}">
                <x-icon name="arrow-down-tray" class="size-4" />
                {{ __('Download year-end pack') }}
            </a>
        @endif
    </x-slot:actions>

    @unless ($summary->hasStatements)
        <section class="flex flex-col items-start gap-4 rounded-2xl bg-white p-6 shadow-xs ring-1 ring-gray-200 sm:flex-row sm:items-center dark:bg-gray-900 dark:ring-white/10">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-600/15 dark:bg-brand-500/10 dark:text-brand-400 dark:ring-brand-400/20">
                <x-icon name="document-text" class="size-5" />
            </span>
            <div class="flex-1">
                <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Upload a statement for each of your accounts') }}</h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('This page adds up income across all of them, leaves out money moved between them, and shows which months are still missing.') }}</p>
            </div>
            <a href="{{ $uploadUrl() }}" class="{{ $primaryButton }}">{{ __('Upload statement') }}</a>
        </section>
    @endunless

    <div class="grid items-start gap-6 lg:grid-cols-3">
        <x-turnover-card :summary="$summary" class="lg:col-span-2" />

        <section class="rounded-2xl bg-white shadow-xs ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="px-5 pt-5 text-base font-semibold text-gray-950 dark:text-white">{{ __('This financial year') }}</h2>
            <ul class="mt-3 divide-y divide-gray-100 px-5 pb-2 dark:divide-white/5">
                @foreach ([
                    [__('Income'), $totals['income'], __('Money in filed under an income category. This is your turnover.'), 'arrow-down-left', 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400'],
                    [__('Spending'), $totals['spending'], __('Money out filed under an expense category.'), 'arrow-up-right', 'bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400'],
                    [__('Moved between your accounts'), $totals['moved'], __('Left out of income and spending.'), 'arrows-right-left', 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300'],
                    [__('Money in not categorised yet'), $totals['uncategorised'], __('Could be income. File it on the statement pages.'), 'tag', 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300'],
                ] as [$label, $kobo, $hint, $icon, $iconClasses])
                    <li class="flex items-start gap-3 py-3.5">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-lg {{ $iconClasses }}">
                            <x-icon :name="$icon" class="size-4" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="flex items-baseline justify-between gap-3 text-sm font-medium text-gray-950 dark:text-white">
                                {{ $label }}
                                <span class="font-semibold tabular-nums">{{ $naira($kobo) }}</span>
                            </p>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    {{-- Which months each account has a statement for --}}
    <section class="rounded-2xl bg-white shadow-xs ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10" aria-labelledby="coverage-heading">
        <div class="flex flex-wrap items-start justify-between gap-4 px-5 pt-5 sm:px-6">
            <div>
                <h2 id="coverage-heading" class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Statements on file') }}</h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    @if ($summary->coverage === [])
                        {{ __('Add your naira bank accounts to see which months have statements.') }}
                    @elseif ($gaps > 0)
                        {{ trans_choice(':count month is missing or only partly covered across :accounts. Turnover may be understated until it’s uploaded.|:count months are missing or only partly covered across :accounts. Turnover may be understated until they’re uploaded.', $gaps, ['accounts' => trans_choice(':count account|:count accounts', $summary->accountsWithGaps())]) }}
                    @else
                        {{ __('Every month so far has a statement for every account.') }}
                    @endif
                </p>
            </div>
            <ul class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-gray-600 dark:text-gray-400">
                <li class="flex items-center gap-1.5"><span class="size-3 rounded-[3px] bg-brand-600 dark:bg-brand-500"></span>{{ __('Covered') }}</li>
                <li class="flex items-center gap-1.5"><span class="flex size-3 overflow-hidden rounded-[3px] bg-brand-100 dark:bg-brand-500/15"><span class="w-1/2 bg-brand-600 dark:bg-brand-500"></span></span>{{ __('Part of the month') }}</li>
                <li class="flex items-center gap-1.5"><span class="size-3 rounded-[3px] bg-rose-50 ring-1 ring-rose-300 ring-inset dark:bg-rose-500/10 dark:ring-rose-400/40"></span>{{ __('Missing') }}</li>
                <li class="flex items-center gap-1.5"><span class="size-3 rounded-[3px] border border-dashed border-gray-300 dark:border-white/15"></span>{{ __('Not due yet') }}</li>
            </ul>
        </div>

        @if ($summary->coverage !== [])
            <div class="mt-5 overflow-x-auto px-5 pb-5 sm:px-6">
                <table class="w-full min-w-[46rem] table-fixed border-separate border-spacing-x-1 border-spacing-y-1.5">
                    <thead>
                        <tr>
                            <th scope="col" class="w-52 pr-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400"><span class="sr-only">{{ __('Account') }}</span></th>
                            @foreach ($summary->months as $month)
                                <th scope="col" class="text-center text-xs font-medium text-gray-500 dark:text-gray-400">
                                    {{ $month['start']->translatedFormat('M') }}
                                    @if ($loop->first || $month['start']->month === 1)
                                        <span class="block text-[0.65rem] font-normal text-gray-400 dark:text-gray-500">{{ $month['start']->format('Y') }}</span>
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary->coverage as $row)
                            <tr>
                                <th scope="row" class="pr-3 text-left font-normal">
                                    <span class="flex items-center gap-2.5">
                                        <x-bank-logo :bank="$row['account']->bank" class="size-7 rounded-lg" />
                                        <span class="min-w-0">
                                            <span class="block truncate text-sm font-medium text-gray-950 dark:text-white">{{ $row['account']->auditLabel() }}</span>
                                            <span class="block max-w-40 truncate text-xs text-gray-500 dark:text-gray-400">{{ $row['account']->account_name }}</span>
                                        </span>
                                    </span>
                                </th>
                                @foreach ($row['months'] as $cell)
                                    @php
                                        $monthName = $cell['start']->translatedFormat('F Y');
                                        $label = match ($cell['status']) {
                                            'full' => __(':account, :month: covered. Open the statement.', ['account' => $row['account']->auditLabel(), 'month' => $monthName]),
                                            'partial' => __(':account, :month: :covered of :days days covered. Open the statement.', ['account' => $row['account']->auditLabel(), 'month' => $monthName, 'covered' => $cell['daysCovered'], 'days' => $cell['days']]),
                                            'missing' => __(':account, :month: no statement. Upload it.', ['account' => $row['account']->auditLabel(), 'month' => $monthName]),
                                            default => __(':account, :month: not due yet.', ['account' => $row['account']->auditLabel(), 'month' => $monthName]),
                                        };
                                        $url = match ($cell['status']) {
                                            'full', 'partial' => route('businesses.statements.show', [$business, $cell['upload']]),
                                            'missing' => $uploadUrl($row['account']->ulid),
                                            default => null,
                                        };
                                    @endphp
                                    <td class="p-0">
                                        @if ($url)
                                            <a href="{{ $url }}" title="{{ $label }}" aria-label="{{ $label }}" @class([
                                                'group flex h-8 overflow-hidden rounded-md transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
                                                'bg-brand-600 hover:bg-brand-700 dark:bg-brand-500 dark:hover:bg-brand-400' => $cell['status'] === 'full',
                                                'bg-brand-100 dark:bg-brand-500/15' => $cell['status'] === 'partial',
                                                'items-center justify-center bg-rose-50 ring-1 ring-rose-300 ring-inset hover:bg-rose-100 dark:bg-rose-500/10 dark:ring-rose-400/40 dark:hover:bg-rose-500/20' => $cell['status'] === 'missing',
                                            ])>
                                                @if ($cell['status'] === 'partial')
                                                    <span class="bg-brand-600 group-hover:bg-brand-700 dark:bg-brand-500" style="width: {{ round($cell['daysCovered'] / $cell['days'] * 100) }}%"></span>
                                                @elseif ($cell['status'] === 'missing')
                                                    <x-icon name="plus" class="size-3.5 text-rose-400 opacity-0 transition group-hover:opacity-100 group-focus-visible:opacity-100" />
                                                @endif
                                            </a>
                                        @else
                                            <span title="{{ $label }}" class="block h-8 rounded-md border border-dashed border-gray-200 dark:border-white/10"><span class="sr-only">{{ $label }}</span></span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="px-5 pt-4 pb-5 sm:px-6">
                <a href="{{ route('businesses.bank-accounts', [$business, 'add' => 1]) }}" class="{{ $secondaryButton }}">
                    <x-icon name="plus" class="size-4 text-gray-500 dark:text-gray-400" />
                    {{ __('Add a bank account') }}
                </a>
            </div>
        @endif
    </section>

    {{-- Income month by month --}}
    <section class="rounded-2xl bg-white shadow-xs ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10" aria-labelledby="months-heading">
        <div class="flex flex-wrap items-start justify-between gap-4 px-5 pt-5 sm:px-6">
            <div>
                <h2 id="months-heading" class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Month by month') }}</h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('Income in each month, with money in that isn’t categorised yet on top.') }}</p>
            </div>
            <ul class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-gray-600 dark:text-gray-400">
                <li class="flex items-center gap-1.5"><span class="size-3 rounded-[3px] bg-brand-600 dark:bg-brand-400"></span>{{ __('Income') }}</li>
                <li class="flex items-center gap-1.5"><span class="size-3 rounded-[3px] {{ $stripes }}"></span>{{ __('Not categorised yet') }}</li>
            </ul>
        </div>

        <div class="px-5 pt-6 pb-2 sm:px-6" aria-hidden="true">
            @if ($top > 0)
                <div class="flex gap-3">
                    {{-- Amounts along the side --}}
                    <div class="relative h-48 w-10 shrink-0 text-right text-[0.7rem] text-gray-400 tabular-nums dark:text-gray-500">
                        @foreach ($ticks as $tick)
                            <span class="absolute right-0 -translate-y-1/2" style="top: {{ 100 - $height($tick) }}%">{{ $compact($tick) }}</span>
                        @endforeach
                    </div>
                    <div class="relative h-48 flex-1">
                        @foreach ($ticks as $tick)
                            <div class="absolute inset-x-0 h-px bg-gray-100 dark:bg-white/5" style="top: {{ 100 - $height($tick) }}%"></div>
                        @endforeach
                        <div class="relative flex h-full items-end">
                            @foreach ($summary->months as $month)
                                @php($total = $month['incomeKobo'] + $month['uncategorisedInKobo'])
                                <div class="group relative flex h-full flex-1 items-end justify-center">
                                    @if ($total > 0)
                                        <div class="flex w-3/5 max-w-6 flex-col gap-0.5" style="height: {{ $height($total) }}%">
                                            @if ($month['uncategorisedInKobo'] > 0)
                                                <div @class(['min-h-0.5 rounded-t', $stripes]) style="flex: {{ $month['uncategorisedInKobo'] }} 1 0"></div>
                                            @endif
                                            @if ($month['incomeKobo'] > 0)
                                                <div @class(['min-h-0.5 bg-brand-600 transition group-hover:bg-brand-700 dark:bg-brand-400 dark:group-hover:bg-brand-300', 'rounded-t' => $month['uncategorisedInKobo'] === 0]) style="flex: {{ $month['incomeKobo'] }} 1 0"></div>
                                            @endif
                                        </div>
                                    @endif
                                    @if ($month['status'] !== 'future')
                                        <div class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-2 hidden w-max -translate-x-1/2 rounded-lg bg-gray-950 px-3 py-2 text-xs text-white shadow-lg group-hover:block dark:bg-gray-800 dark:ring-1 dark:ring-white/10">
                                            <p class="font-semibold">{{ $month['start']->translatedFormat('F Y') }}</p>
                                            <p class="mt-1 flex justify-between gap-4 text-gray-300"><span>{{ __('Income') }}</span><span class="font-medium text-white tabular-nums">{{ $naira($month['incomeKobo']) }}</span></p>
                                            <p class="flex justify-between gap-4 text-gray-300"><span>{{ __('Not categorised') }}</span><span class="font-medium text-white tabular-nums">{{ $naira($month['uncategorisedInKobo']) }}</span></p>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="mt-2 flex pl-[3.25rem] text-[0.7rem] text-gray-500 dark:text-gray-400">
                    @foreach ($summary->months as $month)
                        <span @class(['min-w-0 flex-1 text-center', 'text-gray-300 dark:text-gray-600' => $month['status'] === 'future'])>
                            <span class="sm:hidden">{{ mb_substr($month['start']->translatedFormat('M'), 0, 1) }}</span>
                            <span class="hidden sm:inline">{{ $month['start']->translatedFormat('M') }}</span>
                        </span>
                    @endforeach
                </div>
            @else
                <p class="rounded-xl border border-dashed border-gray-200 px-4 py-10 text-center text-sm text-gray-500 dark:border-white/10 dark:text-gray-400">{{ __('No money in this financial year yet.') }}</p>
            @endif
        </div>

        <div class="mt-4 overflow-x-auto border-t border-gray-100 dark:border-white/5">
            <table class="w-full min-w-[40rem] text-sm">
                <thead>
                    <tr class="text-xs text-gray-500 dark:text-gray-400">
                        <th scope="col" class="py-3 pr-3 pl-5 text-left font-medium sm:pl-6">{{ __('Month') }}</th>
                        <th scope="col" class="px-3 py-3 text-right font-medium">{{ __('Income') }}</th>
                        <th scope="col" class="px-3 py-3 text-right font-medium">{{ __('Spending') }}</th>
                        <th scope="col" class="px-3 py-3 text-right font-medium">{{ __('Moved between accounts') }}</th>
                        <th scope="col" class="py-3 pr-5 pl-3 text-right font-medium sm:pr-6">{{ __('Not categorised (in)') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($summary->months as $month)
                        @php($future = $month['status'] === 'future')
                        <tr @class(['text-gray-950 dark:text-white' => ! $future, 'text-gray-400 dark:text-gray-600' => $future])>
                            <th scope="row" class="py-2.5 pr-3 pl-5 text-left font-medium sm:pl-6">{{ $month['start']->translatedFormat('F Y') }}</th>
                            @foreach (['incomeKobo', 'spendingKobo', 'movedKobo', 'uncategorisedInKobo'] as $column)
                                <td @class(['py-2.5 text-right tabular-nums', 'px-3' => ! $loop->last, 'pr-5 pl-3 sm:pr-6' => $loop->last, 'text-gray-400 dark:text-gray-500' => ! $future && $month[$column] === 0])>
                                    {{ $future ? '–' : $naira($month[$column]) }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t border-gray-200 font-semibold text-gray-950 dark:border-white/10 dark:text-white">
                        <th scope="row" class="py-3 pr-3 pl-5 text-left sm:pl-6">{{ __('Total') }}</th>
                        <td class="px-3 py-3 text-right tabular-nums">{{ $naira($totals['income']) }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ $naira($totals['spending']) }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ $naira($totals['moved']) }}</td>
                        <td class="py-3 pr-5 pl-3 text-right tabular-nums sm:pr-6">{{ $naira($totals['uncategorised']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</x-layouts.app>
