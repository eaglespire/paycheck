@use('App\Enums\CategoryKind')
@use('App\Enums\UploadStatus')
@use('App\Models\Transaction')

@php
    $secondaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-white px-4 text-sm font-semibold text-gray-700 shadow-xs ring-1 ring-gray-300 transition hover:bg-gray-50';
    $subtleButton = 'inline-flex h-10 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-100 hover:text-gray-950 disabled:opacity-60';
    $dangerButton = 'inline-flex h-10 items-center rounded-lg bg-red-600 px-4 text-sm font-semibold text-white shadow-xs transition hover:bg-red-700 disabled:opacity-60';
    $primaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white shadow-[inset_0_1px_0_0_rgb(255_255_255/0.14),0_1px_2px_0_rgb(0_0_0/0.1)] ring-1 ring-brand-800 transition hover:bg-brand-800 disabled:opacity-60';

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
                <span x-cloak x-show="confirming" class="text-sm text-gray-600">{{ $statement->wasRead() ? __('Delete it and its rows?') : __('Delete it?') }}</span>
                <button type="button" x-cloak x-show="confirming" @click="cancel()" class="{{ $subtleButton }}">{{ __('Keep') }}</button>
                <button type="button" x-cloak x-show="confirming" @click="run()" :disabled="busy" class="{{ $dangerButton }}">{{ __('Delete') }}</button>
                <p x-cloak x-show="error" x-text="error" role="alert" class="text-sm text-red-600"></p>
            </div>
        @endif
    </x-slot:actions>

    <div class="flex flex-col gap-6">
        @if ($statement->isBeingRead())
            {{-- Reading --}}
            <section
                x-data="statementWatcher({ urls: @js([route('api.v1.businesses.statements.show', [$business, $statement])]) })"
                class="flex flex-col items-center gap-4 rounded-2xl bg-white px-6 py-16 text-center shadow-xs ring-1 ring-gray-200"
                aria-live="polite"
            >
                <span class="grid size-14 place-items-center rounded-2xl bg-brand-50 text-brand-700 ring-1 ring-brand-600/15">
                    <svg class="size-7 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".2" stroke-width="2.5" /><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" /></svg>
                </span>
                <div class="flex max-w-sm flex-col gap-1">
                    <h2 class="text-base font-semibold text-gray-950">{{ __('Reading your statement…') }}</h2>
                    <p class="text-sm text-gray-500">{{ __('This usually takes a minute or two. You can leave this page; the results will be here when you come back.') }}</p>
                </div>
            </section>
        @elseif ($statement->status === UploadStatus::Failed)
            {{-- Couldn't read --}}
            <section class="flex flex-col items-center gap-4 rounded-2xl bg-white px-6 py-16 text-center shadow-xs ring-1 ring-gray-200">
                <span class="grid size-14 place-items-center rounded-2xl bg-red-50 text-red-600 ring-1 ring-red-600/15">
                    <x-icon name="exclamation-circle" class="size-7" />
                </span>
                <div class="flex max-w-md flex-col gap-1">
                    <h2 class="text-base font-semibold text-gray-950">{{ __('We couldn’t read this statement') }}</h2>
                    <p class="text-sm text-gray-600">{{ $statement->failure_reason }}</p>
                    <p class="mt-1 text-sm text-gray-500">{{ __('It doesn’t count toward your monthly uploads.') }}</p>
                </div>
                @if ($business->hasActiveSubscription())
                    <a href="{{ route('businesses.statements', [$business, 'upload' => 1]) }}" class="{{ $primaryButton }} mt-1">
                        <x-icon name="arrow-up-tray" class="size-4" />
                        {{ __('Upload a statement') }}
                    </a>
                @endif
            </section>
        @else
            {{-- The check --}}
            @if ($statement->status === UploadStatus::Completed)
                <div class="flex items-start gap-3 rounded-2xl bg-brand-50 px-5 py-4 ring-1 ring-brand-600/15" role="status">
                    <x-icon name="check-circle" class="mt-0.5 size-5 shrink-0 text-brand-700" />
                    <div>
                        <p class="text-sm font-semibold text-brand-900">{{ __('Balances add up') }}</p>
                        <p class="text-sm text-brand-800">{{ __('Every row’s balance follows from the one before, and the totals match the statement’s closing balance.') }}</p>
                    </div>
                </div>
            @else
                <div class="flex items-start gap-3 rounded-2xl bg-amber-50 px-5 py-4 ring-1 ring-amber-600/20" role="status">
                    <x-icon name="exclamation-triangle" class="mt-0.5 size-5 shrink-0 text-amber-600" />
                    <div class="flex min-w-0 flex-col gap-2">
                        <p class="text-sm font-semibold text-amber-950">{{ __('Check this statement against your PDF') }}</p>
                        <ul class="flex list-disc flex-col gap-1 pl-4 text-sm text-amber-900">
                            @if ($accountMatches === false)
                                <li>{{ __('The account number on the statement (:printed) doesn’t match :account. Was it uploaded to the right account?', ['printed' => $statement->summary('account_number'), 'account' => $accountLabel]) }}</li>
                            @endif
                            @if (($check['totals_add_up'] ?? null) === false)
                                <li>{{ __('Opening balance plus money in, minus money out, comes to :expected, but the statement’s closing balance is :closing.', ['expected' => Transaction::formatNaira((int) $check['expected_closing_kobo']), 'closing' => Transaction::formatNaira((int) $statement->closing_balance_kobo)]) }}</li>
                            @endif
                            @if ($mismatchCount > 0)
                                <li>{{ trans_choice('On :count row, the balance doesn’t follow from the row before. It’s marked below.|On :count rows, the balance doesn’t follow from the row before. They’re marked below.', $mismatchCount) }}</li>
                            @endif
                            @if (($check['result'] ?? null) === 'unchecked')
                                <li>{{ __('This statement doesn’t show balances, so the figures couldn’t be checked. Compare the totals below with your statement.') }}</li>
                            @endif
                        </ul>
                    </div>
                </div>
            @endif

            {{-- Totals --}}
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-stat-tile :label="__('Money in')" icon="arrow-right">
                    <p class="text-xl font-semibold tracking-tight text-gray-950 tabular-nums">{{ Transaction::formatNaira((int) ($check['credits_kobo'] ?? 0)) }}</p>
                </x-stat-tile>
                <x-stat-tile :label="__('Money out')" icon="arrow-up-tray">
                    <p class="text-xl font-semibold tracking-tight text-gray-950 tabular-nums">{{ Transaction::formatNaira((int) ($check['debits_kobo'] ?? 0)) }}</p>
                </x-stat-tile>
                <x-stat-tile :label="__('Closing balance')" icon="banknotes">
                    <p class="text-xl font-semibold tracking-tight text-gray-950 tabular-nums">{{ $statement->closing_balance_kobo === null ? '—' : Transaction::formatNaira($statement->closing_balance_kobo) }}</p>
                    @if ($statement->opening_balance_kobo !== null)
                        <p class="-mt-2 text-xs text-gray-500">{{ __('Opening: :amount', ['amount' => Transaction::formatNaira($statement->opening_balance_kobo)]) }}</p>
                    @endif
                </x-stat-tile>
                <x-stat-tile :label="__('Rows saved')" icon="document-text">
                    <p class="text-xl font-semibold tracking-tight text-gray-950 tabular-nums">{{ number_format((int) $statement->summary('saved')) }}</p>
                    @if ($skipped > 0)
                        <p class="-mt-2 text-xs text-gray-500">{{ trans_choice(':count already saved from another statement|:count already saved from other statements', $skipped) }}</p>
                    @endif
                </x-stat-tile>
            </div>

            {{-- Rows --}}
            <section x-data="statementRows(@js($rowsConfig))" @keydown.escape.window="editing = false" class="flex flex-col gap-3">
                <div class="overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-200">
                    <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 px-5 pt-4 pb-3">
                        <div class="flex min-w-0 flex-col gap-1.5">
                            <h2 class="flex items-center gap-2 text-base font-semibold text-gray-950">
                                {{ __('Transactions') }}
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600 tabular-nums">{{ number_format($transactions->total()) }}</span>
                            </h2>
                            @if ($transactions->total() > 0)
                                <div class="flex items-center gap-2.5">
                                    <div class="h-1.5 w-28 overflow-hidden rounded-full bg-gray-100" aria-hidden="true">
                                        <div class="h-full rounded-full bg-brand-600 transition-all" :style="`width: ${Math.round(categorised / {{ $transactions->total() }} * 100)}%`"></div>
                                    </div>
                                    <p class="text-xs text-gray-500 tabular-nums" x-text="@js(__(':done of :total categorised', ['total' => number_format($transactions->total())])).replace(':done', categorised.toLocaleString())"></p>
                                </div>
                            @endif
                        </div>
                        @if ($canEdit)
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($canSuggest && $transactions->isNotEmpty())
                                    <button type="button" x-cloak x-show="count('suggested') > 0" @click="acceptSuggestions()" :disabled="busy" class="{{ $secondaryButton }} h-9!">
                                        <x-icon name="check" class="size-4 text-violet-600" />
                                        <span x-text="count('suggested') === 1 ? @js(__('Accept 1 suggestion')) : @js(__('Accept :count suggestions')).replace(':count', count('suggested'))"></span>
                                    </button>
                                    <button type="button" x-cloak x-show="canAskForSuggestions" @click="suggest()" :disabled="busy" class="{{ $secondaryButton }} h-9!">
                                        <svg x-show="suggesting" class="size-4 animate-spin text-violet-600" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".2" stroke-width="2.5" /><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" /></svg>
                                        <x-icon name="sparkles" x-show="! suggesting" class="size-4 text-violet-600" />
                                        <span x-text="suggesting ? @js(__('Suggesting…')) : @js(__('Suggest categories'))"></span>
                                    </button>
                                @endif
                                <button type="button" @click="edit()" class="{{ $secondaryButton }} h-9!">
                                    <x-icon name="plus" class="size-4" />
                                    {{ __('Add a missing row') }}
                                </button>
                            </div>
                        @endif
                    </div>

                    @if ($transactions->isEmpty())
                        <p class="border-t border-gray-100 px-5 py-10 text-center text-sm text-gray-500">{{ $skipped > 0 ? __('Every row on this statement was already saved from another statement.') : __('This statement has no transactions in its period.') }}</p>
                    @else
                        {{-- Filters --}}
                        <div class="flex gap-1 overflow-x-auto border-y border-gray-100 bg-gray-50/60 px-4 py-2" role="tablist" aria-label="{{ __('Show') }}">
                            @foreach (['all' => __('All'), 'uncategorised' => __('Not categorised'), 'suggested' => __('Suggested'), 'flagged' => __('Don’t add up'), 'in' => __('Money in'), 'out' => __('Money out')] as $filter => $label)
                                <button
                                    type="button"
                                    role="tab"
                                    @click="filter = @js($filter); selected = []"
                                    :aria-selected="filter === @js($filter)"
                                    :class="filter === @js($filter) ? 'bg-white text-gray-950 shadow-xs ring-1 ring-gray-200' : 'text-gray-600 hover:text-gray-950'"
                                    @if (in_array($filter, ['flagged', 'suggested'], true)) x-show="count(@js($filter)) > 0" @endif
                                    class="flex shrink-0 items-center gap-1.5 rounded-md px-2.5 py-1 text-sm font-medium whitespace-nowrap transition"
                                >
                                    {{ $label }}
                                    <span class="text-xs text-gray-400 tabular-nums" x-text="count(@js($filter))"></span>
                                </button>
                            @endforeach
                        </div>

                        <p x-cloak x-show="notice" x-text="notice" role="alert" class="flex items-center gap-1.5 border-b border-red-100 bg-red-50 px-5 py-2.5 text-sm text-red-700"></p>

                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[62rem] text-sm">
                                <thead class="border-b border-gray-100 text-left text-xs font-medium text-gray-500">
                                    <tr>
                                        <th scope="col" class="w-10 py-2.5 pl-5">
                                            <input type="checkbox" @change="toggleAll()" :checked="allVisibleSelected" @disabled(! $canEdit) class="size-4 rounded border-gray-300 accent-brand-700" aria-label="{{ __('Select all rows shown') }}">
                                        </th>
                                        <th scope="col" class="px-3 py-2.5 font-medium">{{ __('Date') }}</th>
                                        <th scope="col" class="px-3 py-2.5 font-medium">{{ __('Description') }}</th>
                                        <th scope="col" class="px-3 py-2.5 font-medium">{{ __('Category') }}</th>
                                        <th scope="col" class="px-3 py-2.5 text-right font-medium">{{ __('Money in') }}</th>
                                        <th scope="col" class="px-3 py-2.5 text-right font-medium">{{ __('Money out') }}</th>
                                        <th scope="col" class="px-3 py-2.5 text-right font-medium">{{ __('Balance') }}</th>
                                        <th scope="col" class="w-12 py-2.5 pr-4"><span class="sr-only">{{ __('Correct') }}</span></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <template x-for="row in rows" :key="row.id">
                                        <tr x-show="isVisible(row)" :class="{ 'bg-amber-50/70': row.flagged, 'bg-brand-50/50': ! row.flagged && selected.includes(row.id) }" class="group align-top">
                                            <td class="py-3 pl-5">
                                                <input type="checkbox" :checked="selected.includes(row.id)" @change="toggle(row)" @disabled(! $canEdit) class="mt-0.5 size-4 rounded border-gray-300 accent-brand-700" :aria-label="@js(__('Select the row from :date')).replace(':date', row.dateLabel)">
                                            </td>
                                            <td class="px-3 py-3 whitespace-nowrap text-gray-700 tabular-nums" x-text="row.dateLabel"></td>
                                            <td class="max-w-sm px-3 py-3">
                                                <p class="break-words text-gray-950" x-text="row.narration"></p>
                                                <p x-show="row.reference" class="mt-0.5 text-xs text-gray-500" x-text="@js(__('Ref: :reference')).replace(':reference', row.reference)"></p>
                                                <div x-show="row.flagged || row.corrected || row.added" class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                                    <span x-show="row.flagged" class="flex items-center gap-1 text-xs font-medium text-amber-800">
                                                        <x-icon name="exclamation-triangle" class="size-3.5" />
                                                        {{ __('The balance here doesn’t follow from the row before') }}
                                                    </span>
                                                    <span x-show="row.corrected" class="rounded-md bg-gray-100 px-1.5 py-0.5 text-[11px] font-semibold text-gray-600">{{ __('Corrected') }}</span>
                                                    <span x-show="row.added" class="rounded-md bg-gray-100 px-1.5 py-0.5 text-[11px] font-semibold text-gray-600">{{ __('Added by hand') }}</span>
                                                </div>
                                            </td>
                                            <td class="px-3 py-2.5">
                                                <div class="flex items-center gap-1.5">
                                                    <div class="relative w-48">
                                                        <select
                                                            @change="setCategory(row, $event.target.value)"
                                                            @disabled(! $canEdit)
                                                            :class="row.category ? 'text-gray-950' : 'text-gray-500'"
                                                            class="h-8 w-full appearance-none truncate rounded-md border border-gray-200 bg-white pr-7 pl-2.5 text-sm shadow-xs transition hover:border-gray-300 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none disabled:bg-gray-50"
                                                            :aria-label="@js(__('Category for the row from :date')).replace(':date', row.dateLabel)"
                                                        >
                                                            <option value="" :selected="! row.category && ! row.archivedCategory">{{ __('Not categorised') }}</option>
                                                            <template x-if="row.archivedCategory && ! row.category">
                                                                <option value="" disabled selected x-text="@js(__(':name (archived)')).replace(':name', row.archivedCategory)"></option>
                                                            </template>
                                                            <template x-for="group in groupsFor(row.direction)" :key="group.kind">
                                                                <optgroup :label="group.label">
                                                                    <template x-for="category in group.categories" :key="category.id">
                                                                        <option :value="category.id" :selected="category.id === row.category" x-text="category.name"></option>
                                                                    </template>
                                                                </optgroup>
                                                            </template>
                                                        </select>
                                                        <x-icon name="chevron-up-down" class="pointer-events-none absolute top-1/2 right-2 size-4 -translate-y-1/2 text-gray-400" />
                                                    </div>
                                                    <span
                                                        x-show="row.category && (row.categorySource === 'rule' || row.categorySource === 'built_in')"
                                                        title="{{ __('Filed by a rule. Change it if it’s wrong.') }}"
                                                        class="rounded-md bg-sky-50 px-1.5 py-0.5 text-[11px] font-semibold text-sky-700 ring-1 ring-sky-600/15"
                                                    >{{ __('auto') }}</span>
                                                </div>
                                                <button
                                                    type="button"
                                                    x-show="! row.category && row.suggested"
                                                    @click="setCategory(row, row.suggested)"
                                                    @disabled(! $canEdit)
                                                    title="{{ __('Suggested by AI. Click to accept it.') }}"
                                                    class="mt-1.5 inline-flex max-w-64 items-center gap-1 rounded-md bg-violet-50 px-1.5 py-0.5 text-xs font-medium text-violet-800 ring-1 ring-violet-600/20 transition enabled:hover:bg-violet-100 disabled:cursor-default"
                                                >
                                                    <x-icon name="sparkles" class="size-3.5 shrink-0 text-violet-500" />
                                                    <span class="truncate" x-text="categoryName(row.suggested)"></span>
                                                    @if ($canEdit)
                                                        <span class="ml-0.5 flex shrink-0 items-center gap-0.5 border-l border-violet-600/20 pl-1.5 font-semibold text-violet-700">
                                                            <x-icon name="check" class="size-3.5" />
                                                            {{ __('Accept') }}
                                                        </span>
                                                    @endif
                                                </button>
                                            </td>
                                            <td class="px-3 py-3 text-right whitespace-nowrap font-medium text-brand-700 tabular-nums" x-text="row.direction === 'credit' ? row.amountLabel : ''"></td>
                                            <td class="px-3 py-3 text-right whitespace-nowrap text-gray-950 tabular-nums" x-text="row.direction === 'debit' ? row.amountLabel : ''"></td>
                                            <td :class="row.flagged ? 'font-semibold text-amber-900' : 'text-gray-500'" class="px-3 py-3 text-right whitespace-nowrap tabular-nums" x-text="row.balanceLabel"></td>
                                            <td class="py-2 pr-4 text-right">
                                                @if ($canEdit)
                                                    <button type="button" @click="edit(row)" class="grid size-8 place-items-center rounded-md text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 focus-visible:text-gray-700" :aria-label="@js(__('Correct the row from :date')).replace(':date', row.dateLabel)">
                                                        <x-icon name="pencil-square" class="size-4" />
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            <p x-cloak x-show="visibleIds.length === 0" class="px-5 py-10 text-center text-sm text-gray-500">{{ __('No rows here.') }}</p>
                        </div>
                    @endif
                </div>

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

                <p class="flex items-start gap-2 text-xs text-gray-500">
                    <x-icon name="information-circle" class="size-4! text-gray-400" />
                    <span>
                        {{ __('Rows marked “auto” were filed by a rule; change the category if it’s wrong. Purple suggestions come from AI and don’t count until you accept them. Spotted a misread amount or date? Use the pencil to correct it, and the balances are checked again.') }}
                        <a href="{{ route('businesses.categories', $business) }}" class="font-medium text-brand-700 hover:text-brand-800">{{ __('Categories and rules') }}</a>
                    </span>
                </p>

                {{-- Bulk categorising --}}
                <div x-cloak x-show="selected.length > 0" x-transition.opacity class="fixed inset-x-0 bottom-5 z-30 flex justify-center px-4">
                    <div class="flex w-full max-w-2xl flex-wrap items-center gap-3 rounded-xl bg-gray-950 px-4 py-3 text-sm text-white shadow-2xl ring-1 ring-black/10">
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
                <div x-cloak x-show="similar && selected.length === 0" x-transition.opacity class="fixed inset-x-0 bottom-5 z-30 flex justify-center px-4" role="status">
                    <div class="flex w-full max-w-xl items-start gap-3 rounded-xl bg-white p-4 shadow-2xl ring-1 ring-gray-200">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-700 ring-1 ring-brand-600/15">
                            <x-icon name="sparkles" class="size-4.5" />
                        </span>
                        <div class="flex min-w-0 flex-1 flex-col gap-3">
                            <div class="flex flex-col gap-0.5">
                                <p class="text-sm font-semibold text-gray-950" x-text="similar && (similar.count === 1 ? @js(__('File 1 more row like this under :category?')) : @js(__('File :count more rows like this under :category?'))).replace(':count', similar.count).replace(':category', similar.categoryName)"></p>
                                <p class="text-sm text-gray-600" x-text="similar && (similar.direction === 'credit' ? @js(__('Money in containing “:phrase” will go under :category, here and on future statements.')) : @js(__('Money out containing “:phrase” will go under :category, here and on future statements.'))).replace(':phrase', similar.phrase).replace(':category', similar.categoryName)"></p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" @click="applySimilar()" :disabled="busy" class="{{ $primaryButton }} h-9!">{{ __('File them and remember') }}</button>
                                <button type="button" @click="similar = null" class="{{ $subtleButton }} h-9!">{{ __('Not now') }}</button>
                            </div>
                        </div>
                        <button type="button" @click="similar = null" class="-mt-1 -mr-1 grid size-7 shrink-0 place-items-center rounded-md text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                            <x-icon name="x-mark" class="size-4" />
                            <span class="sr-only">{{ __('Close') }}</span>
                        </button>
                    </div>
                </div>

                {{-- Correct or add a row --}}
                @if ($canEdit)
                    <x-dialog show="editing" :label="__('Correct a row')" class="max-w-lg!">
                        <form @submit.prevent="save()" novalidate>
                            <div class="flex items-start justify-between gap-4 px-6 pt-6">
                                <div>
                                    <h2 class="text-base font-semibold text-gray-950" x-text="form.id ? @js(__('Correct this row')) : @js(__('Add a missing row'))"></h2>
                                    <p class="text-sm text-gray-500" x-text="form.id ? @js(__('Change what was misread. The balances are checked again when you save.')) : @js(__('Copy it from your PDF. The balances are checked again when you save.'))"></p>
                                </div>
                                <button type="button" @click="editing = false" class="-mt-1 -mr-2 grid size-8 shrink-0 place-items-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                                    <x-icon name="x-mark" class="size-4" />
                                    <span class="sr-only">{{ __('Close') }}</span>
                                </button>
                            </div>

                            <div class="flex flex-col gap-5 px-6 py-6">
                                <fieldset class="flex flex-col gap-2">
                                    <legend class="mb-2 text-sm font-medium text-gray-800">{{ __('Money') }}</legend>
                                    <div class="grid grid-cols-2 gap-1 rounded-lg bg-gray-100 p-1">
                                        @foreach (['credit' => __('Money in'), 'debit' => __('Money out')] as $direction => $label)
                                            <label :class="form.direction === @js($direction) ? 'bg-white text-gray-950 shadow-xs ring-1 ring-gray-200' : 'text-gray-600 hover:text-gray-950'" class="flex h-9 cursor-pointer items-center justify-center rounded-md text-sm font-semibold transition has-focus-visible:ring-2 has-focus-visible:ring-brand-600/40">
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
                                    <label for="narration" class="text-sm font-medium text-gray-800">{{ __('Description') }}</label>
                                    <textarea id="narration" x-model="form.narration" rows="2" aria-describedby="narration-error" :class="hasError('narration') && 'border-red-400! focus:border-red-500! focus:ring-red-500/10!'" class="block w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-base text-gray-950 shadow-xs transition hover:border-gray-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none"></textarea>
                                    <p id="narration-error" x-cloak x-show="hasError('narration')" class="flex items-start gap-1.5 text-sm text-red-600">
                                        <x-icon name="exclamation-circle" class="mt-px size-4" />
                                        <span x-text="errors.narration"></span>
                                    </p>
                                </div>

                                <div class="grid gap-5 sm:grid-cols-2">
                                    <x-form.input name="balance" model="form.balance" :label="__('Balance after (₦)')" :optional="true" inputmode="decimal" />
                                    <x-form.input name="reference" model="form.reference" :label="__('Reference')" :optional="true" />
                                </div>

                                <p x-cloak x-show="message" x-text="message" role="alert" class="text-sm text-red-600"></p>
                            </div>

                            <div class="flex flex-col-reverse gap-3 border-t border-gray-100 bg-gray-50/70 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <template x-if="form.id">
                                        <button type="button" @click="destroy()" :disabled="busy" :class="confirmingDelete ? '{{ $dangerButton }}' : '{{ $subtleButton }} text-red-600! hover:bg-red-50!'">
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
                    </x-dialog>
                @endif
            </section>
        @endif
    </div>
</x-layouts.app>
