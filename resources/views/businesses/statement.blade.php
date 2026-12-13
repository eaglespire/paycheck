@use('App\Enums\CategoryKind')
@use('App\Enums\UploadStatus')
@use('App\Models\Transaction')

@php
    $secondaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-white px-4 text-sm font-semibold text-gray-700 shadow-xs ring-1 ring-gray-300 transition hover:bg-gray-50 disabled:opacity-60 dark:bg-white/5 dark:text-gray-200 dark:ring-white/15 dark:hover:bg-white/10';
    $subtleButton = 'inline-flex h-10 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-100 hover:text-gray-950 disabled:opacity-60 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-white';
    $dangerButton = 'inline-flex h-10 items-center gap-1.5 rounded-lg bg-red-600 px-4 text-sm font-semibold text-white shadow-xs transition hover:bg-red-700 disabled:opacity-60 dark:bg-red-500 dark:hover:bg-red-400';
    $primaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white shadow-[inset_0_1px_0_0_rgb(255_255_255/0.14),0_1px_2px_0_rgb(0_0_0/0.1)] ring-1 ring-brand-800 transition hover:bg-brand-800 disabled:opacity-60 dark:bg-brand-600 dark:ring-brand-500 dark:hover:bg-brand-500';
    $card = 'rounded-2xl bg-white shadow-xs ring-1 ring-gray-950/[0.07] dark:bg-gray-900 dark:ring-white/10';
    $fieldClasses = 'block w-full rounded-lg border border-gray-300 bg-white px-3.5 text-base text-gray-950 shadow-xs transition hover:border-gray-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none dark:border-white/15 dark:bg-white/5 dark:text-white dark:hover:border-white/25';

    $timezone = config('app.display_timezone');
    $account = $statement->bankAccount;
    $accountLabel = $account?->auditLabel() ?? __('Removed account');
    $period = $statement->period_start && $statement->period_end
        ? $statement->period_start->translatedFormat('j M Y').' – '.$statement->period_end->translatedFormat('j M Y')
        : null;

    $check = $statement->summary('balance_check') ?? [];
    $mismatchCount = (int) ($check['mismatch_count'] ?? 0);
    $accountMatches = $statement->summary('account_matches');
    $skipped = (int) $statement->summary('skipped_duplicates');
    $credits = (int) ($check['credits_kobo'] ?? 0);
    $debits = (int) ($check['debits_kobo'] ?? 0);
    $net = $credits - $debits;
    $balancesResult = $check['result'] ?? null;
    $totalRows = $transactions?->total() ?? 0;

    $rowsConfig = [
        'rows' => $rows,
        'categories' => $categories->map(fn ($category) => ['id' => $category->ulid, 'name' => $category->name, 'kind' => $category->kind->value])->values(),
        'kindLabels' => collect(CategoryKind::cases())->mapWithKeys(fn (CategoryKind $kind) => [$kind->value => $kind->label()]),
        'categorised' => $categorised,
        'urls' => [
            'category' => route('api.v1.businesses.transactions.category', [$business, '__ID__']),
            'categorise' => route('api.v1.businesses.transactions.categorise', $business),
            'rules' => route('api.v1.businesses.category-rules.store', $business),
            'update' => route('api.v1.businesses.transactions.update', [$business, '__ID__']),
            'destroy' => route('api.v1.businesses.transactions.destroy', [$business, '__ID__']),
            'transfer' => route('api.v1.businesses.transactions.transfer.store', [$business, '__ID__']),
            'store' => route('api.v1.businesses.statements.transactions.store', [$business, $statement]),
            'suggest' => route('api.v1.businesses.statements.suggestions.store', [$business, $statement]),
            'acceptSuggestions' => route('api.v1.businesses.statements.suggestions.accept', [$business, $statement]),
        ],
        'text' => [
            'ruleSaved' => __('Done. 1 more row filed, and new rows like it will be filed for you.|Done. :count more rows filed, and new rows like these will be filed for you.'),
            'categorised' => __('1 row filed under :category.|:count rows filed under :category.'),
            'corrected' => __('Row corrected. The balances were checked again.'),
            'added' => __('Row added. The balances were checked again.'),
            'deleted' => __('Row deleted. The balances were checked again.'),
            'suggested' => __('Suggested a category for 1 row. Check it, then accept it if it’s right.|Suggested a category for :count rows. Check them, then accept the ones that are right.'),
            'noSuggestions' => __('No suggestions this time. None of the rows clearly fit a category.'),
            'accepted' => __('1 row filed under its suggested category.|:count rows filed under their suggested categories.'),
            'uncategorised' => __('Not categorised'),
            'transferConfirmed' => __('Paired as money moved between your own accounts. Neither half counts as income or spending.'),
            'transferRemoved' => __('Unpaired. Both rows need a category again.'),
            'everythingElse' => __('Everything else'),
            'failed' => __('Something went wrong. Please try again.'),
            'offline' => __('We could not reach the server. Check your connection and try again.'),
        ],
    ];
@endphp

<x-layouts.app :title="$period ? __('Statement for :period', ['period' => $period]) : $statement->original_name" :business="$business" :eyebrow="$accountLabel">
    <x-slot:description>
        {{ $statement->original_name }}
        · {{ $statement->uploader
            ? __('uploaded by :name on :date', ['name' => $statement->uploader->name, 'date' => $statement->created_at->setTimezone($timezone)->translatedFormat('j F Y')])
            : __('uploaded on :date', ['date' => $statement->created_at->setTimezone($timezone)->translatedFormat('j F Y')]) }}
    </x-slot:description>

    <x-slot:actions>
        <a href="{{ route('businesses.statements', $business) }}" class="{{ $secondaryButton }}">{{ __('All statements') }}</a>
        @if ($canDelete && ! $statement->isBeingRead())
            <div
                x-data="apiAction({
                    url: @js(route('api.v1.businesses.statements.destroy', [$business, $statement])),
                    method: 'DELETE',
                    confirm: true,
                    redirect: @js(route('businesses.statements', $business)),
                    flash: @js(__('Statement deleted.')),
                })"
                class="flex items-center gap-2"
            >
                <button type="button" x-show="! confirming" @click="run()" class="{{ $subtleButton }}">{{ __('Delete') }}</button>
                <span x-cloak x-show="confirming" class="text-sm text-gray-600 dark:text-gray-300">{{ $statement->wasRead() ? __('Delete it and its rows?') : __('Delete it?') }}</span>
                <button type="button" x-cloak x-show="confirming" @click="cancel()" class="{{ $subtleButton }}">{{ __('Keep') }}</button>
                <button type="button" x-cloak x-show="confirming" @click="run()" :disabled="busy" class="{{ $dangerButton }}">{{ __('Delete') }}</button>
                <p x-cloak x-show="error" x-text="error" role="alert" class="text-sm text-red-600 dark:text-red-400"></p>
            </div>
        @endif
    </x-slot:actions>

    @if ($statement->isBeingRead())
        {{-- Reading --}}
        <section
            x-data="statementWatcher({ urls: @js([route('api.v1.businesses.statements.show', [$business, $statement])]) })"
            class="{{ $card }} flex flex-col items-center gap-4 px-6 py-16 text-center"
            aria-live="polite"
        >
            <span class="grid size-14 place-items-center rounded-2xl bg-brand-50 text-brand-700 ring-1 ring-brand-600/15 dark:bg-brand-500/10 dark:text-brand-400 dark:ring-brand-400/20">
                <svg class="size-7 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".2" stroke-width="2.5" /><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" /></svg>
            </span>
            <div class="flex max-w-sm flex-col gap-1">
                <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Reading your statement…') }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('This usually takes a minute or two. You can leave this page; the results will be here when you come back.') }}</p>
            </div>
        </section>
    @elseif ($statement->status === UploadStatus::Failed)
        {{-- Couldn't read --}}
        <section class="{{ $card }} flex flex-col items-center gap-4 px-6 py-16 text-center">
            <span class="grid size-14 place-items-center rounded-2xl bg-red-50 text-red-600 ring-1 ring-red-600/15 dark:bg-red-500/10 dark:text-red-400 dark:ring-red-400/20">
                <x-icon name="exclamation-circle" class="size-7" />
            </span>
            <div class="flex max-w-md flex-col gap-1">
                <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('We couldn’t read this statement') }}</h2>
                <p class="text-sm text-gray-600 dark:text-gray-300">{{ $statement->failure_reason }}</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('It doesn’t count toward your monthly uploads.') }}</p>
            </div>
            @if ($business->hasActiveSubscription())
                <a href="{{ route('businesses.statements', [$business, 'upload' => 1]) }}" class="{{ $primaryButton }} mt-1">
                    <x-icon name="arrow-up-tray" class="size-4" />
                    {{ __('Upload a statement') }}
                </a>
            @endif
        </section>
    @else
        <div x-data="statementRows(@js($rowsConfig))" @keydown.escape.window="editing = false; picker = null" class="flex flex-col gap-6">
            <div class="grid gap-6 lg:grid-cols-3">
                {{-- Balance --}}
                <section class="{{ $card }} flex flex-col overflow-hidden lg:col-span-2">
                    <div class="flex flex-wrap items-start justify-between gap-3 px-6 pt-5">
                        <div class="flex min-w-0 items-center gap-3">
                            @if ($account?->bank)
                                <x-bank-logo :bank="$account->bank" class="size-10" />
                            @endif
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $accountLabel }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $period ?? __('Period not shown') }}</p>
                            </div>
                        </div>
                        @if ($statement->status === UploadStatus::Completed)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-800 ring-1 ring-brand-600/15 dark:bg-brand-500/10 dark:text-brand-300 dark:ring-brand-400/20">
                                <x-icon name="check-circle" class="size-4" />
                                {{ __('Balances add up') }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20">
                                <x-icon name="exclamation-triangle" class="size-4" />
                                {{ __('Needs a look') }}
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-end gap-x-8 gap-y-3 px-6 pt-6">
                        <div class="flex flex-col gap-1">
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Closing balance') }}</p>
                            <p class="text-3xl font-semibold tracking-tight text-gray-950 tabular-nums sm:text-4xl dark:text-white">{{ $statement->closing_balance_kobo === null ? '—' : Transaction::formatNaira($statement->closing_balance_kobo) }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 pb-1.5 text-sm">
                            @if ($statement->opening_balance_kobo !== null)
                                <span class="text-gray-500 dark:text-gray-400">{{ __('from :amount', ['amount' => Transaction::formatNaira($statement->opening_balance_kobo)]) }}</span>
                            @endif
                            <span @class([
                                'rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums',
                                'bg-brand-50 text-brand-800 dark:bg-brand-500/10 dark:text-brand-300' => $net >= 0,
                                'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300' => $net < 0,
                            ])>{{ ($net >= 0 ? '+' : '−').Transaction::formatNaira(abs($net)) }}</span>
                        </div>
                    </div>

                    @if (count($balances) >= 2)
                        <x-balance-chart :values="$balances" class="mt-auto h-28 pt-4 text-brand-600 dark:text-brand-400" />
                        <div class="flex justify-between border-t border-gray-100 px-6 py-2.5 text-xs text-gray-400 dark:border-white/5 dark:text-gray-500">
                            <span>{{ $statement->period_start?->translatedFormat('j M') }}</span>
                            <span>{{ __('Running balance') }}</span>
                            <span>{{ $statement->period_end?->translatedFormat('j M') }}</span>
                        </div>
                    @else
                        <div class="pb-6"></div>
                    @endif
                </section>

                {{-- Review --}}
                <section class="{{ $card }} flex flex-col gap-4 p-5">
                    <h2 class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('Review') }}</h2>
                    <ul class="flex flex-col gap-4">
                        @php
                            $balanceItem = match (true) {
                                $balancesResult === 'unchecked' => ['muted', __('Balances not shown'), __('This statement doesn’t show balances, so the figures couldn’t be checked. Compare the totals with your statement.')],
                                $statement->status === UploadStatus::Completed || ($balancesResult === 'passed') => ['ok', __('Balances add up'), __('Every row’s balance follows from the one before, and the totals match the statement’s closing balance.')],
                                default => ['warn', __('Check this statement against your PDF'), null],
                            };
                            $accountItem = match ($accountMatches) {
                                true => ['ok', __('Account number matches'), null],
                                false => ['warn', __('Account number doesn’t match'), __('The account number on the statement (:printed) doesn’t match :account. Was it uploaded to the right account?', ['printed' => $statement->summary('account_number'), 'account' => $accountLabel])],
                                default => ['muted', __('Account number not shown'), null],
                            };
                        @endphp

                        @foreach ([$balanceItem, $accountItem] as [$tone, $heading, $detail])
                            <li class="flex items-start gap-3">
                                <span @class([
                                    'mt-px grid size-6 shrink-0 place-items-center rounded-full',
                                    'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400' => $tone === 'ok',
                                    'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400' => $tone === 'warn',
                                    'bg-gray-100 text-gray-400 dark:bg-white/5 dark:text-gray-500' => $tone === 'muted',
                                ])>
                                    <x-icon :name="match ($tone) { 'ok' => 'check', 'warn' => 'exclamation-triangle', default => 'information-circle' }" class="size-3.5" stroke-width="2" />
                                </span>
                                <div class="flex min-w-0 flex-col gap-1">
                                    <p class="text-sm font-medium text-gray-950 dark:text-white">{{ $heading }}</p>
                                    @if ($detail)
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $detail }}</p>
                                    @endif
                                    @if ($tone === 'warn' && $loop->first)
                                        <ul class="flex list-disc flex-col gap-1 pl-4 text-xs text-amber-900 dark:text-amber-200">
                                            @if (($check['totals_add_up'] ?? null) === false)
                                                <li>{{ __('Opening balance plus money in, minus money out, comes to :expected, but the statement’s closing balance is :closing.', ['expected' => Transaction::formatNaira((int) $check['expected_closing_kobo']), 'closing' => Transaction::formatNaira((int) $statement->closing_balance_kobo)]) }}</li>
                                            @endif
                                            @if ($mismatchCount > 0)
                                                <li>
                                                    {{ trans_choice('On :count row, the balance doesn’t follow from the row before.|On :count rows, the balance doesn’t follow from the row before.', $mismatchCount) }}
                                                    <button type="button" @click="filter = 'flagged'; $refs.rows.scrollIntoView({ behavior: 'smooth' })" class="font-semibold underline underline-offset-2">{{ __('Show them') }}</button>
                                                </li>
                                            @endif
                                        </ul>
                                    @endif
                                </div>
                            </li>
                        @endforeach

                        <li class="flex items-start gap-3">
                            <svg class="mt-px size-6 shrink-0 -rotate-90" viewBox="0 0 36 36" aria-hidden="true">
                                <circle cx="18" cy="18" r="15" fill="none" stroke-width="5" class="stroke-gray-100 dark:stroke-white/10" />
                                <circle cx="18" cy="18" r="15" fill="none" stroke-width="5" pathLength="100" stroke-linecap="round" class="stroke-brand-600 transition-all dark:stroke-brand-400" :stroke-dasharray="`${ {{ $totalRows }} > 0 ? Math.round(categorised / {{ $totalRows }} * 100) : 0 } 100`" />
                            </svg>
                            <div class="flex min-w-0 flex-col gap-1">
                                <p class="text-sm font-medium text-gray-950 tabular-nums dark:text-white" x-text="@js(__(':done of :total categorised', ['total' => number_format($totalRows)])).replace(':done', categorised.toLocaleString())"></p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    <span x-show="count('suggested') > 0" x-text="count('suggested') === 1 ? @js(__('1 has a suggestion waiting.')) : @js(__(':count have suggestions waiting.')).replace(':count', count('suggested'))"></span>
                                    <span x-show="count('suggested') === 0 && categorised < {{ $totalRows }}">{{ __('Categorise them to see where the money went.') }}</span>
                                    <span x-show="{{ $totalRows }} > 0 && categorised >= {{ $totalRows }}">{{ __('Every row has a category.') }}</span>
                                </p>
                            </div>
                        </li>

                        @if ($transfersMatched > 0)
                            <li class="flex items-start gap-3">
                                <span class="mt-px grid size-6 shrink-0 place-items-center rounded-full bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                                    <x-icon name="arrows-right-left" class="size-3.5" />
                                </span>
                                <div class="flex min-w-0 flex-col gap-1">
                                    <p class="text-sm font-medium text-gray-950 dark:text-white">{{ trans_choice(':count transfer between your accounts|:count transfers between your accounts', $transfersMatched, ['count' => number_format($transfersMatched)]) }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('Paired with the other account’s statement, so they don’t count as income or spending.') }}</p>
                                </div>
                            </li>
                        @endif

                        <li class="flex items-start gap-3">
                            <span class="mt-px grid size-6 shrink-0 place-items-center rounded-full bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400">
                                <x-icon name="document-text" class="size-3.5" />
                            </span>
                            <div class="flex min-w-0 flex-col gap-1">
                                <p class="text-sm font-medium text-gray-950 dark:text-white">{{ trans_choice(':count row saved|:count rows saved', (int) $statement->summary('saved'), ['count' => number_format((int) $statement->summary('saved'))]) }}</p>
                                @if ($skipped > 0)
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ trans_choice(':count already saved from another statement|:count already saved from other statements', $skipped) }}</p>
                                @endif
                            </div>
                        </li>
                    </ul>
                </section>
            </div>

            {{-- Where the money went --}}
            <div class="grid gap-6 md:grid-cols-2">
                @foreach (['credit' => [__('Money in'), $credits, 'arrow-down-left', 'in'], 'debit' => [__('Money out'), $debits, 'arrow-up-right', 'out']] as $direction => [$heading, $total, $icon, $filter])
                    <section class="{{ $card }} flex flex-col gap-4 p-5">
                        <div class="flex items-center justify-between gap-3">
                            <p class="flex items-center gap-2.5 text-sm font-medium text-gray-600 dark:text-gray-300">
                                <span @class([
                                    'grid size-7 place-items-center rounded-full',
                                    'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400' => $direction === 'credit',
                                    'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' => $direction === 'debit',
                                ])>
                                    <x-icon :name="$icon" class="size-3.5" stroke-width="2" />
                                </span>
                                {{ $heading }}
                            </p>
                            <button type="button" @click="filter = @js($filter); $refs.rows.scrollIntoView({ behavior: 'smooth' })" class="text-xs font-medium text-gray-500 tabular-nums hover:text-gray-950 dark:text-gray-400 dark:hover:text-white" x-text="count(@js($filter)) === 1 ? @js(__('1 row')) : @js(__(':count rows')).replace(':count', count(@js($filter)))"></button>
                        </div>
                        <p class="text-2xl font-semibold tracking-tight text-gray-950 tabular-nums dark:text-white">{{ Transaction::formatNaira($total) }}</p>

                        <ul class="flex flex-col gap-3">
                            <template x-for="item in breakdown(@js($direction))" :key="item.name">
                                <li class="flex flex-col gap-1.5">
                                    <div class="flex items-baseline justify-between gap-3 text-sm">
                                        <span x-text="item.name" :class="item.kind === 'uncategorised' ? 'text-gray-400 dark:text-gray-500' : 'text-gray-700 dark:text-gray-200'" class="truncate"></span>
                                        <span x-text="item.label" class="shrink-0 text-gray-500 tabular-nums dark:text-gray-400"></span>
                                    </div>
                                    <div class="h-1.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5">
                                        <div
                                            class="h-full rounded-full transition-all"
                                            :class="item.kind === 'uncategorised' ? 'bg-gray-300 dark:bg-white/15' : @js($direction === 'credit' ? 'bg-brand-500 dark:bg-brand-400' : 'bg-gray-800 dark:bg-gray-300')"
                                            :style="`width: ${Math.max(1.5, item.share * 100)}%`"
                                        ></div>
                                    </div>
                                </li>
                            </template>
                            <li x-show="breakdown(@js($direction)).length === 0" class="text-sm text-gray-400 dark:text-gray-500">{{ $direction === 'credit' ? __('No money came in on this statement.') : __('No money went out on this statement.') }}</li>
                        </ul>
                        @if ($transactions?->hasPages())
                            <p class="mt-auto text-xs text-gray-400 dark:text-gray-500">{{ __('The split is for the rows on this page.') }}</p>
                        @endif
                    </section>
                @endforeach
            </div>

            {{-- Rows --}}
            <section x-ref="rows" class="{{ $card }} scroll-mt-20">
                <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 px-5 pt-5 pb-4">
                    <h2 class="flex items-center gap-2 text-base font-semibold text-gray-950 dark:text-white">
                        {{ __('Transactions') }}
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600 tabular-nums dark:bg-white/10 dark:text-gray-300">{{ number_format($totalRows) }}</span>
                    </h2>
                    @if ($canEdit)
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($canSuggest && $transactions->isNotEmpty())
                                <button type="button" x-cloak x-show="count('suggested') > 0" @click="acceptSuggestions()" :disabled="busy" class="{{ $secondaryButton }} h-9! px-3!">
                                    <x-icon name="check" class="size-4 text-violet-600 dark:text-violet-400" />
                                    <span x-text="count('suggested') === 1 ? @js(__('Accept 1 suggestion')) : @js(__('Accept :count suggestions')).replace(':count', count('suggested'))"></span>
                                </button>
                                <button type="button" x-cloak x-show="canAskForSuggestions" @click="suggest()" :disabled="busy" class="{{ $secondaryButton }} h-9! px-3!">
                                    <svg x-show="suggesting" class="size-4 animate-spin text-violet-600 dark:text-violet-400" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".2" stroke-width="2.5" /><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" /></svg>
                                    <x-icon name="sparkles" x-show="! suggesting" class="size-4 text-violet-600 dark:text-violet-400" />
                                    <span x-text="suggesting ? @js(__('Suggesting…')) : @js(__('Suggest categories'))"></span>
                                </button>
                            @endif
                            <button type="button" @click="edit()" class="{{ $secondaryButton }} h-9! px-3!">
                                <x-icon name="plus" class="size-4" />
                                {{ __('Add a missing row') }}
                            </button>
                        </div>
                    @endif
                </div>

                @if ($transactions->isEmpty())
                    <p class="border-t border-gray-100 px-5 py-12 text-center text-sm text-gray-500 dark:border-white/5 dark:text-gray-400">{{ $skipped > 0 ? __('Every row on this statement was already saved from another statement.') : __('This statement has no transactions in its period.') }}</p>
                @else
                    {{-- Search and filters --}}
                    <div class="flex flex-col gap-3 border-y border-gray-100 bg-gray-50/70 px-5 py-3 md:flex-row md:items-center dark:border-white/5 dark:bg-white/[0.02]">
                        <label class="relative md:w-72">
                            <span class="sr-only">{{ __('Search rows') }}</span>
                            <x-icon name="magnifying-glass" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-400" />
                            <input type="search" x-model.debounce.150ms="search" placeholder="{{ __('Search descriptions, references, amounts') }}" class="h-9 w-full rounded-lg border border-gray-200 bg-white pr-3 pl-9 text-sm text-gray-950 shadow-xs placeholder:text-gray-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-white dark:placeholder:text-gray-500">
                        </label>
                        <div class="-mx-1 flex gap-1 overflow-x-auto px-1" role="tablist" aria-label="{{ __('Show') }}">
                            @foreach (['all' => __('All'), 'uncategorised' => __('Not categorised'), 'suggested' => __('Suggested'), 'flagged' => __('Don’t add up'), 'in' => __('Money in'), 'out' => __('Money out')] as $filter => $label)
                                <button
                                    type="button"
                                    role="tab"
                                    @click="filter = @js($filter); selected = []"
                                    :aria-selected="filter === @js($filter)"
                                    :class="filter === @js($filter) ? 'bg-white text-gray-950 shadow-xs ring-1 ring-gray-200 dark:bg-white/10 dark:text-white dark:ring-white/10' : 'text-gray-600 hover:text-gray-950 dark:text-gray-400 dark:hover:text-white'"
                                    @if (in_array($filter, ['flagged', 'suggested'], true)) x-show="count(@js($filter)) > 0" @endif
                                    class="flex shrink-0 items-center gap-1.5 rounded-md px-2.5 py-1.5 text-sm font-medium whitespace-nowrap transition"
                                >
                                    {{ $label }}
                                    <span class="text-xs text-gray-400 tabular-nums dark:text-gray-500" x-text="count(@js($filter))"></span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <p x-cloak x-show="notice" x-text="notice" role="alert" class="border-b border-red-100 bg-red-50 px-5 py-2.5 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300"></p>

                    @if ($canEdit)
                        <div class="flex items-center gap-3 border-b border-gray-100 px-5 py-2 text-xs text-gray-500 dark:border-white/5 dark:text-gray-400">
                            <input type="checkbox" id="select-all" @change="toggleAll()" :checked="allVisibleSelected" class="size-4 rounded border-gray-300 accent-brand-700 dark:accent-brand-500">
                            <label for="select-all">{{ __('Select all shown') }}</label>
                            <span class="ml-auto tabular-nums" x-show="search || filter !== 'all'" x-text="visibleIds.length === 1 ? @js(__('1 row shown')) : @js(__(':count rows shown')).replace(':count', visibleIds.length)"></span>
                        </div>
                    @endif

                    {{-- The rows, by day --}}
                    <div>
                        <template x-for="day in days" :key="day.date">
                            <div>
                                <h3 class="sticky top-14 z-10 border-b border-gray-100 bg-white/90 px-5 py-2 text-xs font-semibold text-gray-500 backdrop-blur lg:top-0 dark:border-white/5 dark:bg-gray-900/90 dark:text-gray-400" x-text="day.label"></h3>
                                <ul class="divide-y divide-gray-100 dark:divide-white/5">
                                    <template x-for="row in day.rows" :key="row.id">
                                        <li
                                            :id="'row-' + row.id"
                                            :class="{
                                                'ring-2 ring-inset ring-indigo-400 bg-indigo-50/60 dark:bg-indigo-500/10': highlighted === row.id,
                                                'bg-amber-50/60 dark:bg-amber-500/[0.06]': row.flagged,
                                                'bg-brand-50/50 dark:bg-brand-500/[0.06]': ! row.flagged && selected.includes(row.id),
                                            }"
                                            class="group flex items-start gap-3 px-5 py-3.5 transition-colors hover:bg-gray-50/80 dark:hover:bg-white/[0.03]"
                                        >
                                            @if ($canEdit)
                                                <input type="checkbox" :checked="selected.includes(row.id)" @change="toggle(row)" class="mt-2.5 size-4 shrink-0 rounded border-gray-300 accent-brand-700 dark:accent-brand-500" :aria-label="@js(__('Select the row from :date')).replace(':date', row.dateLabel)">
                                            @endif

                                            <span
                                                :class="row.direction === 'credit' ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400' : 'bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400'"
                                                class="mt-0.5 hidden size-9 shrink-0 place-items-center rounded-full sm:grid"
                                            >
                                                <x-icon name="arrow-down-left" x-show="row.direction === 'credit'" class="size-4" stroke-width="2" />
                                                <x-icon name="arrow-up-right" x-show="row.direction === 'debit'" class="size-4" stroke-width="2" />
                                            </span>

                                            <div class="grid min-w-0 flex-1 grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-2 sm:grid-cols-[minmax(0,1fr)_16.5rem_9.5rem] sm:items-start">
                                                {{-- What --}}
                                                <div class="order-1 min-w-0">
                                                    <p class="text-sm font-medium break-words text-gray-950 dark:text-white" x-text="row.narration"></p>
                                                    <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                                                        <span x-show="row.reference" x-text="@js(__('Ref :reference')).replace(':reference', row.reference)"></span>
                                                        <span x-show="row.corrected" class="rounded bg-gray-100 px-1.5 py-px font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300">{{ __('Corrected') }}</span>
                                                        <span x-show="row.added" class="rounded bg-gray-100 px-1.5 py-px font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300">{{ __('Added by hand') }}</span>
                                                        <template x-if="row.transfer">
                                                            <span class="inline-flex max-w-full items-center gap-1 rounded-full bg-indigo-50 py-0.5 pr-1 pl-2 font-medium text-indigo-700 ring-1 ring-indigo-600/15 dark:bg-indigo-500/10 dark:text-indigo-300 dark:ring-indigo-400/20">
                                                                <x-icon name="arrows-right-left" class="size-3.5 shrink-0" />
                                                                <a :href="row.transfer.url" :class="row.transfer.url ? 'hover:underline' : 'pointer-events-none'" class="truncate" x-text="(row.direction === 'debit' ? @js(__('Moved to :account')) : @js(__('Moved from :account'))).replace(':account', row.transfer.account)"></a>
                                                                @if ($canEdit)
                                                                    <button type="button" @click="removeTransfer(row)" :disabled="busy" class="grid size-4.5 shrink-0 place-items-center rounded-full text-indigo-500 hover:bg-indigo-100 hover:text-indigo-800 dark:text-indigo-300 dark:hover:bg-indigo-500/20 dark:hover:text-white" title="{{ __('Not a transfer between my accounts') }}">
                                                                        <x-icon name="x-mark" class="size-3" stroke-width="2" />
                                                                        <span class="sr-only">{{ __('Not a transfer between my accounts') }}</span>
                                                                    </button>
                                                                @endif
                                                            </span>
                                                        </template>
                                                        <span x-show="row.flagged" class="flex items-center gap-1 font-medium text-amber-700 dark:text-amber-400">
                                                            <x-icon name="exclamation-triangle" class="size-3.5" />
                                                            {{ __('The balance here doesn’t follow from the row before') }}
                                                        </span>
                                                    </div>
                                                    <template x-if="! row.transfer && row.possibleTransfers.length > 0">
                                                        <div class="mt-2 flex flex-col gap-1.5 rounded-lg bg-indigo-50/70 px-3 py-2 text-xs text-indigo-900 ring-1 ring-indigo-600/10 dark:bg-indigo-500/[0.07] dark:text-indigo-200 dark:ring-indigo-400/15">
                                                            <p class="flex items-center gap-1.5 font-medium">
                                                                <x-icon name="arrows-right-left" class="size-3.5 shrink-0" />
                                                                <span x-text="row.direction === 'debit' ? @js(__('Possibly moved to another of your accounts:')) : @js(__('Possibly moved from another of your accounts:'))"></span>
                                                            </p>
                                                            <template x-for="other in row.possibleTransfers" :key="other.id">
                                                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 pl-5">
                                                                    <span x-text="@js(__(':account on :date')).replace(':account', other.account).replace(':date', other.dateLabel)"></span>
                                                                    @if ($canEdit)
                                                                        <button type="button" @click="confirmTransfer(row, other.id)" :disabled="busy" class="font-semibold text-indigo-700 underline-offset-2 hover:underline disabled:opacity-60 dark:text-indigo-300">{{ __('Yes, pair them') }}</button>
                                                                    @endif
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </template>
                                                </div>

                                                {{-- How much --}}
                                                <div class="order-2 flex flex-col items-end gap-0.5 text-right sm:order-3">
                                                    <p
                                                        :class="row.direction === 'credit' ? 'text-brand-700 dark:text-brand-400' : 'text-gray-950 dark:text-white'"
                                                        class="text-sm font-semibold whitespace-nowrap tabular-nums"
                                                        x-text="(row.direction === 'credit' ? '+' : '−') + row.amountLabel"
                                                    ></p>
                                                    <p :class="row.flagged ? 'font-semibold text-amber-700 dark:text-amber-400' : 'text-gray-400 dark:text-gray-500'" class="text-xs whitespace-nowrap tabular-nums" x-text="row.balanceLabel"></p>
                                                </div>

                                                {{-- Category --}}
                                                <div class="order-3 col-span-2 flex flex-wrap items-center gap-1.5 sm:order-2 sm:col-span-1">
                                                    <button
                                                        type="button"
                                                        x-show="row.category || ! row.suggested"
                                                        @click="openPicker(row, $event.currentTarget)"
                                                        @disabled(! $canEdit)
                                                        :class="row.category
                                                            ? 'bg-gray-100 text-gray-800 ring-gray-950/5 hover:bg-gray-200/70 dark:bg-white/10 dark:text-gray-100 dark:ring-white/10 dark:hover:bg-white/15'
                                                            : 'bg-white text-gray-500 ring-gray-300 ring-dashed hover:text-gray-800 hover:ring-gray-400 dark:bg-transparent dark:text-gray-400 dark:ring-white/20 dark:hover:text-white'"
                                                        class="inline-flex h-7 max-w-full items-center gap-1.5 rounded-full px-2.5 text-xs font-medium ring-1 transition disabled:cursor-default"
                                                        :aria-label="@js(__('Category for the row from :date')).replace(':date', row.dateLabel)"
                                                    >
                                                        <x-icon name="tag" class="size-3.5 shrink-0 opacity-60" />
                                                        <span class="truncate" x-text="row.category ? categoryName(row.category) : (row.archivedCategory ? @js(__(':name (archived)')).replace(':name', row.archivedCategory) : @js(__('Categorise')))"></span>
                                                        @if ($canEdit)
                                                            <x-icon name="chevron-down" class="size-3 shrink-0 opacity-50" />
                                                        @endif
                                                    </button>
                                                    <span
                                                        x-show="row.category && (row.categorySource === 'rule' || row.categorySource === 'built_in')"
                                                        title="{{ __('Filed by a rule. Change it if it’s wrong.') }}"
                                                        class="rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700 ring-1 ring-sky-600/15 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-400/20"
                                                    >{{ __('auto') }}</span>
                                                    <button
                                                        type="button"
                                                        x-show="! row.category && row.suggested"
                                                        @click="setCategory(row, row.suggested)"
                                                        @disabled(! $canEdit)
                                                        title="{{ __('Suggested by AI. Click to accept it.') }}"
                                                        class="inline-flex h-7 max-w-full items-center gap-1 rounded-full bg-violet-50 px-2.5 text-xs font-medium text-violet-800 ring-1 ring-violet-600/20 transition enabled:hover:bg-violet-100 disabled:cursor-default dark:bg-violet-500/10 dark:text-violet-200 dark:ring-violet-400/25 dark:enabled:hover:bg-violet-500/20"
                                                    >
                                                        <x-icon name="sparkles" class="size-3.5 shrink-0 text-violet-500 dark:text-violet-400" />
                                                        <span class="truncate" x-text="categoryName(row.suggested)"></span>
                                                        @if ($canEdit)
                                                            <span class="ml-0.5 flex shrink-0 items-center gap-0.5 border-l border-violet-600/20 pl-1.5 font-semibold dark:border-violet-400/25">
                                                                <x-icon name="check" class="size-3.5" />
                                                                {{ __('Accept') }}
                                                            </span>
                                                        @endif
                                                    </button>
                                                    @if ($canEdit)
                                                        <button
                                                            type="button"
                                                            x-show="! row.category && row.suggested"
                                                            @click="openPicker(row, $event.currentTarget)"
                                                            class="grid size-7 shrink-0 place-items-center rounded-full text-gray-400 ring-1 ring-gray-300 ring-dashed transition hover:text-gray-700 hover:ring-gray-400 dark:text-gray-500 dark:ring-white/20 dark:hover:text-white"
                                                            :aria-label="@js(__('Choose another category for the row from :date')).replace(':date', row.dateLabel)"
                                                            title="{{ __('Choose another category') }}"
                                                        >
                                                            <x-icon name="chevron-down" class="size-3.5" />
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>

                                            @if ($canEdit)
                                                <button type="button" @click="edit(row)" class="-mr-2 grid size-8 shrink-0 place-items-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 sm:opacity-0 sm:group-hover:opacity-100 sm:focus-visible:opacity-100 dark:text-gray-500 dark:hover:bg-white/10 dark:hover:text-white" :aria-label="@js(__('Correct the row from :date')).replace(':date', row.dateLabel)">
                                                    <x-icon name="pencil-square" class="size-4" />
                                                </button>
                                            @endif
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </template>

                        <div x-cloak x-show="days.length === 0" class="flex flex-col items-center gap-2 px-5 py-14 text-center">
                            <x-icon name="magnifying-glass" class="size-6 text-gray-300 dark:text-gray-600" />
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('No rows match.') }}</p>
                            <button type="button" @click="search = ''; filter = 'all'" class="text-sm font-semibold text-brand-700 hover:text-brand-800 dark:text-brand-400 dark:hover:text-brand-300">{{ __('Show all rows') }}</button>
                        </div>
                    </div>
                @endif
            </section>

            @if ($transactions->hasPages())
                <nav class="flex items-center justify-between gap-3" aria-label="{{ __('Pages') }}">
                    @if ($transactions->previousPageUrl())
                        <a href="{{ $transactions->previousPageUrl() }}" class="{{ $secondaryButton }}">{{ __('Earlier rows') }}</a>
                    @else
                        <span></span>
                    @endif
                    @if ($transactions->nextPageUrl())
                        <a href="{{ $transactions->nextPageUrl() }}" class="{{ $secondaryButton }}">
                            {{ __('Later rows') }}
                            <x-icon name="arrow-right" class="size-4!" />
                        </a>
                    @endif
                </nav>
            @endif

            <p class="flex items-start gap-2 text-xs text-gray-500 dark:text-gray-400">
                <x-icon name="information-circle" class="size-4! shrink-0 text-gray-400 dark:text-gray-500" />
                <span>
                    {{ __('Rows marked “auto” were filed by a rule; change the category if it’s wrong. Purple suggestions come from AI and don’t count until you accept them. Money moved between your own accounts is paired with the other account’s statement and doesn’t count as income or spending. Spotted a misread amount or date? Use the pencil to correct it, and the balances are checked again.') }}
                    <a href="{{ route('businesses.categories', $business) }}" class="font-medium text-brand-700 hover:text-brand-800 dark:text-brand-400 dark:hover:text-brand-300">{{ __('Categories and rules') }}</a>
                </span>
            </p>

            {{-- Category picker --}}
            <template x-teleport="body">
                <div>
                    <template x-if="picker">
                        <div
                            x-anchor.bottom-start.offset.6="picker.anchor"
                            @click.outside="picker = null"
                            class="z-50 w-72 rounded-xl bg-white p-1.5 shadow-xl ring-1 ring-gray-950/10 dark:bg-gray-800 dark:shadow-black/50 dark:ring-white/10"
                        >
                            <label class="relative block">
                                <span class="sr-only">{{ __('Find a category') }}</span>
                                <x-icon name="magnifying-glass" class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-gray-400" />
                                <input
                                    type="text"
                                    x-model="pickerQuery"
                                    x-init="$nextTick(() => $el.focus())"
                                    @keydown.enter.prevent="pickFirst()"
                                    placeholder="{{ __('Find a category') }}"
                                    class="h-9 w-full rounded-lg border-0 bg-gray-50 pr-3 pl-8 text-sm text-gray-950 placeholder:text-gray-400 focus:ring-2 focus:ring-brand-600/30 focus:outline-none dark:bg-white/5 dark:text-white"
                                >
                            </label>

                            <div class="mt-1.5 max-h-72 overflow-y-auto">
                                <template x-if="! picker.row.category && picker.row.suggested && ! pickerQuery">
                                    <button type="button" @click="pick(picker.row.suggested)" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-sm font-medium text-violet-800 hover:bg-violet-50 dark:text-violet-200 dark:hover:bg-violet-500/10">
                                        <x-icon name="sparkles" class="size-4 text-violet-500" />
                                        <span class="flex-1 truncate" x-text="categoryName(picker.row.suggested)"></span>
                                        <span class="text-xs font-normal text-violet-500 dark:text-violet-300">{{ __('Suggested') }}</span>
                                    </button>
                                </template>

                                <template x-for="group in pickerGroups" :key="group.kind">
                                    <div>
                                        <p class="px-2.5 pt-2 pb-1 text-[0.7rem] font-semibold tracking-wider text-gray-400 uppercase dark:text-gray-500" x-text="group.label"></p>
                                        <template x-for="category in group.categories" :key="category.id">
                                            <button type="button" @click="pick(category.id)" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-sm text-gray-800 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-white/5">
                                                <span class="flex-1 truncate" x-text="category.name"></span>
                                                <x-icon name="check" x-show="category.id === picker.row.category" class="size-4 text-brand-700 dark:text-brand-400" stroke-width="2" />
                                            </button>
                                        </template>
                                    </div>
                                </template>

                                <p x-show="pickerGroups.length === 0" class="px-2.5 py-3 text-sm text-gray-500 dark:text-gray-400">
                                    {{ __('No category with that name.') }}
                                    <a href="{{ route('businesses.categories', $business) }}" class="font-medium text-brand-700 dark:text-brand-400">{{ __('Add one') }}</a>
                                </p>
                            </div>

                            <template x-if="picker.row.category">
                                <div class="mt-1.5 border-t border-gray-100 pt-1.5 dark:border-white/10">
                                    <button type="button" @click="pick('')" class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-sm text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-white/5">
                                        <x-icon name="x-mark" class="size-4" />
                                        {{ __('Remove the category') }}
                                    </button>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </template>

            {{-- Bulk categorising --}}
            <div x-cloak x-show="selected.length > 0" x-transition.opacity class="fixed inset-x-0 bottom-5 z-30 flex justify-center px-4 lg:pl-64">
                <div class="flex w-full max-w-2xl flex-wrap items-center gap-3 rounded-xl bg-gray-950 px-4 py-3 text-sm text-white shadow-2xl ring-1 ring-black/10 dark:bg-gray-800 dark:ring-white/10">
                    <span class="font-semibold tabular-nums" x-text="@js(__(':count selected')).replace(':count', selected.length)"></span>
                    <div class="relative min-w-48 flex-1">
                        <select x-model="bulkCategory" class="h-9 w-full appearance-none rounded-lg border border-white/15 bg-white/10 pr-8 pl-3 text-sm text-white focus:border-white/40 focus:ring-4 focus:ring-white/10 focus:outline-none" aria-label="{{ __('Category for the selected rows') }}">
                            <option value="" class="text-gray-950">{{ __('Choose a category') }}</option>
                            <template x-for="group in bulkGroups" :key="group.kind">
                                <optgroup :label="group.label" class="text-gray-950">
                                    <template x-for="category in group.categories" :key="category.id">
                                        <option :value="category.id" x-text="category.name" class="text-gray-950"></option>
                                    </template>
                                </optgroup>
                            </template>
                        </select>
                        <x-icon name="chevron-up-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-white/60" />
                    </div>
                    <button type="button" @click="categoriseSelected()" :disabled="! bulkCategory || busy" class="inline-flex h-9 items-center rounded-lg bg-white px-3.5 text-sm font-semibold text-gray-950 transition hover:bg-gray-100 disabled:opacity-50">{{ __('Categorise') }}</button>
                    <button type="button" @click="selected = []" class="inline-flex h-9 items-center rounded-lg px-2.5 text-sm font-semibold text-white/70 transition hover:bg-white/10 hover:text-white">{{ __('Clear') }}</button>
                </div>
            </div>

            {{-- Rows like the one just categorised --}}
            <div x-cloak x-show="similar && selected.length === 0" x-transition.opacity class="fixed inset-x-0 bottom-5 z-30 flex justify-center px-4 lg:pl-64" role="status">
                <div class="flex w-full max-w-xl items-start gap-3 rounded-xl bg-white p-4 shadow-2xl ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-white/10">
                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-700 ring-1 ring-brand-600/15 dark:bg-brand-500/10 dark:text-brand-400 dark:ring-brand-400/20">
                        <x-icon name="sparkles" class="size-4.5" />
                    </span>
                    <div class="flex min-w-0 flex-1 flex-col gap-3">
                        <div class="flex flex-col gap-0.5">
                            <p class="text-sm font-semibold text-gray-950 dark:text-white" x-text="similar && (similar.count === 1 ? @js(__('File 1 more row like this under :category?')) : @js(__('File :count more rows like this under :category?'))).replace(':count', similar.count).replace(':category', similar.categoryName)"></p>
                            <p class="text-sm text-gray-600 dark:text-gray-300" x-text="similar && (similar.direction === 'credit' ? @js(__('Money in containing “:phrase” will go under :category, here and on future statements.')) : @js(__('Money out containing “:phrase” will go under :category, here and on future statements.'))).replace(':phrase', similar.phrase).replace(':category', similar.categoryName)"></p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="applySimilar()" :disabled="busy" class="{{ $primaryButton }} h-9!">{{ __('File them and remember') }}</button>
                            <button type="button" @click="similar = null" class="{{ $subtleButton }} h-9!">{{ __('Not now') }}</button>
                        </div>
                    </div>
                    <button type="button" @click="similar = null" class="-mt-1 -mr-1 grid size-7 shrink-0 place-items-center rounded-md text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-white/10 dark:hover:text-white">
                        <x-icon name="x-mark" class="size-4" />
                        <span class="sr-only">{{ __('Close') }}</span>
                    </button>
                </div>
            </div>

            {{-- Correct or add a row, in a side panel --}}
            @if ($canEdit)
                <template x-teleport="body">
                    <div x-cloak x-show="editing" class="fixed inset-0 z-40" role="dialog" aria-modal="true" aria-label="{{ __('Correct a row') }}">
                        <div x-show="editing" x-transition.opacity class="absolute inset-0 bg-gray-950/30 backdrop-blur-[2px] dark:bg-black/60" @click="editing = false"></div>

                        <form
                            x-show="editing"
                            x-transition:enter="transition duration-300 ease-out"
                            x-transition:enter-start="translate-x-full"
                            x-transition:enter-end="translate-x-0"
                            x-transition:leave="transition duration-200 ease-in"
                            x-transition:leave-start="translate-x-0"
                            x-transition:leave-end="translate-x-full"
                            @submit.prevent="save()"
                            novalidate
                            class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-white shadow-2xl ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
                        >
                            <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-6 py-5 dark:border-white/10">
                                <div>
                                    <h2 class="text-base font-semibold text-gray-950 dark:text-white" x-text="form.id ? @js(__('Correct this row')) : @js(__('Add a missing row'))"></h2>
                                    <p class="text-sm text-gray-500 dark:text-gray-400" x-text="form.id ? @js(__('Change what was misread. The balances are checked again when you save.')) : @js(__('Copy it from your PDF. The balances are checked again when you save.'))"></p>
                                </div>
                                <button type="button" @click="editing = false" class="-mt-1 -mr-2 grid size-8 shrink-0 place-items-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-white/10 dark:hover:text-white">
                                    <x-icon name="x-mark" class="size-4" />
                                    <span class="sr-only">{{ __('Close') }}</span>
                                </button>
                            </div>

                            <div class="flex flex-1 flex-col gap-5 overflow-y-auto px-6 py-6">
                                <fieldset class="flex flex-col gap-2">
                                    <legend class="mb-2 text-sm font-medium text-gray-800 dark:text-gray-200">{{ __('Money') }}</legend>
                                    <div class="grid grid-cols-2 gap-1 rounded-lg bg-gray-100 p-1 dark:bg-white/5">
                                        @foreach (['credit' => __('Money in'), 'debit' => __('Money out')] as $direction => $label)
                                            <label :class="form.direction === @js($direction) ? 'bg-white text-gray-950 shadow-xs ring-1 ring-gray-200 dark:bg-white/10 dark:text-white dark:ring-white/10' : 'text-gray-600 hover:text-gray-950 dark:text-gray-400 dark:hover:text-white'" class="flex h-9 cursor-pointer items-center justify-center rounded-md text-sm font-semibold transition has-focus-visible:ring-2 has-focus-visible:ring-brand-600/40">
                                                <input type="radio" value="{{ $direction }}" x-model="form.direction" class="sr-only">
                                                {{ $label }}
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>

                                <div class="grid gap-5 sm:grid-cols-2">
                                    <x-form.input name="date" type="date" model="form.date" :label="__('Date')" />
                                    <x-form.input name="amount" model="form.amount" :label="__('Amount (₦)')" inputmode="decimal" placeholder="12,500.00" />
                                </div>

                                <div class="flex flex-col gap-2">
                                    <label for="narration" class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ __('Description') }}</label>
                                    <textarea id="narration" x-model="form.narration" rows="3" aria-describedby="narration-error" :class="hasError('narration') && 'border-red-400! focus:border-red-500! focus:ring-red-500/10!'" class="{{ $fieldClasses }} py-2.5"></textarea>
                                    <p id="narration-error" x-cloak x-show="hasError('narration')" class="flex items-start gap-1.5 text-sm text-red-600 dark:text-red-400">
                                        <x-icon name="exclamation-circle" class="mt-px size-4" />
                                        <span x-text="errors.narration"></span>
                                    </p>
                                </div>

                                <div class="grid gap-5 sm:grid-cols-2">
                                    <x-form.input name="balance" model="form.balance" :label="__('Balance after (₦)')" :optional="true" inputmode="decimal" />
                                    <x-form.input name="reference" model="form.reference" :label="__('Reference')" :optional="true" />
                                </div>

                                <p x-cloak x-show="message" x-text="message" role="alert" class="text-sm text-red-600 dark:text-red-400"></p>
                            </div>

                            <div class="flex flex-col-reverse gap-3 border-t border-gray-100 bg-gray-50/70 px-6 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-white/10 dark:bg-white/[0.02]">
                                <div>
                                    <template x-if="form.id">
                                        <button type="button" @click="destroy()" :disabled="busy" :class="confirmingDelete ? '{{ $dangerButton }}' : '{{ $subtleButton }} text-red-600! hover:bg-red-50! dark:text-red-400! dark:hover:bg-red-500/10!'">
                                            <x-icon name="trash" class="size-4" />
                                            <span x-text="confirmingDelete ? @js(__('Delete this row?')) : @js(__('Delete row'))"></span>
                                        </button>
                                    </template>
                                </div>
                                <div class="flex flex-col-reverse gap-3 sm:flex-row">
                                    <button type="button" @click="editing = false" class="{{ $secondaryButton }}">{{ __('Cancel') }}</button>
                                    <button type="submit" :disabled="busy" class="{{ $primaryButton }}" x-text="form.id ? @js(__('Save correction')) : @js(__('Add row'))"></button>
                                </div>
                            </div>
                        </form>
                    </div>
                </template>
            @endif
        </div>
    @endif
</x-layouts.app>
