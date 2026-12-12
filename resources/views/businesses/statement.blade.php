@use('App\Enums\TransactionDirection')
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
    $mismatches = collect($check['mismatches'] ?? []);
    $mismatchCount = (int) ($check['mismatch_count'] ?? 0);
    $accountMatches = $statement->summary('account_matches');
    $skipped = (int) $statement->summary('skipped_duplicates');
    $flaggedRows = $mismatches->map(fn (array $mismatch): string => $mismatch['date'].'|'.$mismatch['shown_kobo'])->flip();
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
            <section class="overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-200">
                <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
                    <h2 class="flex items-center gap-2 text-base font-semibold text-gray-950">
                        {{ __('Transactions') }}
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600 tabular-nums">{{ number_format($transactions->total()) }}</span>
                    </h2>
                </div>

                @if ($transactions->isEmpty())
                    <p class="px-5 py-10 text-center text-sm text-gray-500">{{ $skipped > 0 ? __('Every row on this statement was already saved from another statement.') : __('This statement has no transactions in its period.') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[46rem] text-sm">
                            <thead class="border-b border-gray-100 bg-gray-50/60 text-left text-xs font-medium text-gray-500">
                                <tr>
                                    <th scope="col" class="px-5 py-2.5 font-medium">{{ __('Date') }}</th>
                                    <th scope="col" class="px-3 py-2.5 font-medium">{{ __('Description') }}</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">{{ __('Money in') }}</th>
                                    <th scope="col" class="px-3 py-2.5 text-right font-medium">{{ __('Money out') }}</th>
                                    <th scope="col" class="px-5 py-2.5 text-right font-medium">{{ __('Balance') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($transactions as $transaction)
                                    @php
                                        $isFlagged = $transaction->balance_after_kobo !== null
                                            && $flaggedRows->has($transaction->transacted_on->toDateString().'|'.$transaction->balance_after_kobo);
                                    @endphp
                                    <tr @class(['align-top', 'bg-amber-50/70' => $isFlagged])>
                                        <td class="px-5 py-3 whitespace-nowrap text-gray-700 tabular-nums">{{ $transaction->transacted_on->translatedFormat('j M Y') }}</td>
                                        <td class="max-w-md px-3 py-3">
                                            <p class="break-words text-gray-950">{{ $transaction->narration }}</p>
                                            @if ($transaction->reference)
                                                <p class="mt-0.5 text-xs text-gray-500">{{ __('Ref: :reference', ['reference' => $transaction->reference]) }}</p>
                                            @endif
                                            @if ($isFlagged)
                                                <p class="mt-1 flex items-center gap-1 text-xs font-medium text-amber-800">
                                                    <x-icon name="exclamation-triangle" class="size-3.5" />
                                                    {{ __('The balance here doesn’t follow from the row before') }}
                                                </p>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 text-right whitespace-nowrap font-medium text-brand-700 tabular-nums">
                                            {{ $transaction->direction === TransactionDirection::Credit ? Transaction::formatNaira($transaction->amount_kobo) : '' }}
                                        </td>
                                        <td class="px-3 py-3 text-right whitespace-nowrap text-gray-950 tabular-nums">
                                            {{ $transaction->direction === TransactionDirection::Debit ? Transaction::formatNaira($transaction->amount_kobo) : '' }}
                                        </td>
                                        <td @class(['px-5 py-3 text-right whitespace-nowrap tabular-nums', 'text-gray-500' => ! $isFlagged, 'font-semibold text-amber-900' => $isFlagged])>
                                            {{ $transaction->balance_after_kobo === null ? '—' : Transaction::formatNaira($transaction->balance_after_kobo) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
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

            <p class="flex items-start gap-2 text-xs text-gray-500">
                <x-icon name="information-circle" class="size-4! text-gray-400" />
                {{ __('Spotted a mistake? Correcting rows and sorting them into categories is coming next.') }}
            </p>
        @endif
    </div>
</x-layouts.app>
