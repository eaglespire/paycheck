@use('App\Enums\UploadStatus')

@php
    $secondaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-white dark:bg-gray-900 px-4 text-sm font-semibold text-gray-700 dark:text-gray-200 shadow-xs ring-1 ring-gray-300 dark:ring-white/15 transition hover:bg-gray-50 dark:hover:bg-white/5';
    $primaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 dark:bg-brand-600 px-4 text-sm font-semibold text-white shadow-[inset_0_1px_0_0_rgb(255_255_255/0.14),0_1px_2px_0_rgb(0_0_0/0.1)] ring-1 ring-brand-800 dark:ring-brand-500 transition hover:bg-brand-800 dark:hover:bg-brand-500 disabled:opacity-60';
    $pickerClasses = 'h-11 w-full appearance-none rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 pr-10 pl-3.5 text-base text-gray-950 dark:text-white shadow-xs transition hover:border-gray-400 dark:hover:border-white/25 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 dark:focus:ring-brand-400/20 focus:outline-none';

    $canOpenUpload = $canUpload && $bankAccounts->isNotEmpty();
    $isUsedUp = $uploadsPerMonth !== null && $uploadsThisMonth >= $uploadsPerMonth;
    $beingRead = $statements->filter(fn ($statement) => $statement->isBeingRead());
    $maxMegabytes = intdiv(config('statements.max_upload_kb'), 1024);
@endphp

<x-layouts.app :title="__('Statements')" :business="$business" :eyebrow="$business->name">
    <x-slot:description>
        {{ __('Upload a bank statement PDF and we’ll turn it into records, checked against the statement’s own balances.') }}
    </x-slot:description>

    @if ($canOpenUpload && $statements->isNotEmpty())
        <x-slot:actions>
            <button type="button" x-data @click="$dispatch('open-upload-statement')" class="{{ $primaryButton }}">
                <x-icon name="arrow-up-tray" class="size-4" />
                {{ __('Upload statement') }}
            </button>
        </x-slot:actions>
    @endif

    <div
        x-data="{ uploading: @js($canOpenUpload && $openUploadOnLoad) }"
        @open-upload-statement.window="uploading = true"
        @keydown.escape.window="uploading = false"
        class="flex flex-col gap-6"
    >
        @if ($beingRead->isNotEmpty())
            <div x-data="statementWatcher({ urls: @js($beingRead->map(fn ($statement) => route('api.v1.businesses.statements.show', [$business, $statement]))->values()) })"></div>
        @endif

        @if ($uploadsPerMonth !== null && $canUpload)
            <p @class(['flex items-center gap-2 text-sm', 'text-gray-500 dark:text-gray-400' => ! $isUsedUp, 'text-amber-700 dark:text-amber-400' => $isUsedUp])>
                <x-icon name="document-text" @class(['size-4', 'text-gray-400 dark:text-gray-500' => ! $isUsedUp, 'text-amber-600 dark:text-amber-400' => $isUsedUp]) />
                {{ trans_choice(':used of :count upload used this month|:used of :count uploads used this month', $uploadsPerMonth, ['used' => min($uploadsThisMonth, $uploadsPerMonth)]) }}
                @if ($isUsedUp)
                    <span>· {{ __('more become available on the 1st') }}</span>
                @endif
            </p>
        @endif

        @if (! $hasBankAccounts)
            {{-- No accounts yet --}}
            <section class="flex flex-col items-center gap-4 rounded-2xl bg-white dark:bg-gray-900 px-6 py-16 text-center shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
                <span class="grid size-14 place-items-center rounded-2xl bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20">
                    <x-icon name="building-library" class="size-7" />
                </span>
                <div class="flex max-w-sm flex-col gap-1">
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Add a bank account first') }}</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Each statement belongs to one of your accounts, so we can check its account number and keep records per account.') }}</p>
                </div>
                <a href="{{ route('businesses.bank-accounts', [$business, 'add' => 1]) }}" class="{{ $primaryButton }} mt-1">
                    <x-icon name="plus" class="size-4" />
                    {{ __('Add a bank account') }}
                </a>
            </section>
        @elseif ($statements->isEmpty())
            {{-- No statements yet --}}
            <section class="flex flex-col items-center gap-4 rounded-2xl bg-white dark:bg-gray-900 px-6 py-16 text-center shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
                <span class="grid size-14 place-items-center rounded-2xl bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20">
                    <x-icon name="document-text" class="size-7" />
                </span>
                <div class="flex max-w-sm flex-col gap-1">
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Turn a statement into records') }}</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        @if ($bankAccounts->isEmpty())
                            {{ __('Statements can be read for naira accounts. Add a naira account to get started.') }}
                        @elseif (! $canUpload)
                            {{ __('Uploading statements needs an active plan.') }}
                        @else
                            {{ __('Download the PDF from your bank’s app or internet banking and upload it here. It takes about a minute to read.') }}
                        @endif
                    </p>
                </div>
                @if ($canOpenUpload)
                    <button type="button" @click="uploading = true" class="{{ $primaryButton }} mt-1">
                        <x-icon name="arrow-up-tray" class="size-4" />
                        {{ __('Upload your first statement') }}
                    </button>
                @endif
            </section>
        @else
            {{-- Statements --}}
            <section class="overflow-hidden rounded-2xl bg-white dark:bg-gray-900 shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
                <div class="flex items-center justify-between gap-3 border-b border-gray-100 dark:border-white/10 px-5 py-4">
                    <h2 class="flex items-center gap-2 text-base font-semibold text-gray-950 dark:text-white">
                        {{ __('Uploaded statements') }}
                        <span class="rounded-full bg-gray-100 dark:bg-white/10 px-2 py-0.5 text-xs font-semibold text-gray-600 dark:text-gray-300 tabular-nums">{{ $statements->count() }}</span>
                    </h2>
                </div>

                <div class="hidden grid-cols-[minmax(0,1fr)_13rem_6rem_11rem_1.5rem] gap-4 border-b border-gray-100 dark:border-white/10 bg-gray-50/60 dark:bg-white/[0.03] px-5 py-2.5 text-xs font-medium text-gray-500 dark:text-gray-400 md:grid">
                    <span>{{ __('Statement') }}</span>
                    <span>{{ __('Period') }}</span>
                    <span class="text-right">{{ __('Rows') }}</span>
                    <span>{{ __('Status') }}</span>
                    <span class="sr-only">{{ __('Open') }}</span>
                </div>

                <ul class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($statements as $statement)
                        @php
                            $account = $statement->bankAccount;
                            $period = $statement->period_start && $statement->period_end
                                ? $statement->period_start->translatedFormat('j M Y').' – '.$statement->period_end->translatedFormat('j M Y')
                                : null;
                        @endphp
                        <li>
                            <a href="{{ route('businesses.statements.show', [$business, $statement]) }}" class="group grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2 px-5 py-4 transition hover:bg-gray-50/70 dark:hover:bg-white/[0.03] md:grid-cols-[minmax(0,1fr)_13rem_6rem_11rem_1.5rem]">
                                <div class="flex min-w-0 items-center gap-3">
                                    @if ($account)
                                        <x-bank-logo :bank="$account->bank" />
                                    @endif
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $account?->auditLabel() ?? __('Removed account') }}</p>
                                        <p class="truncate text-sm text-gray-500 dark:text-gray-400">
                                            {{ $statement->original_name }}
                                            <span class="text-gray-300 dark:text-gray-600">·</span>
                                            {{ $statement->uploader ? __(':name, :date', ['name' => $statement->uploader->name, 'date' => $statement->created_at->setTimezone(config('app.display_timezone'))->translatedFormat('j M')]) : $statement->created_at->setTimezone(config('app.display_timezone'))->translatedFormat('j M') }}
                                        </p>
                                    </div>
                                </div>

                                <span class="hidden text-sm text-gray-700 dark:text-gray-200 tabular-nums md:block">{{ $period ?? '—' }}</span>
                                <span class="hidden text-right text-sm text-gray-700 dark:text-gray-200 tabular-nums md:block">{{ $statement->wasRead() ? number_format((int) $statement->summary('saved')) : '—' }}</span>

                                <span class="max-md:col-start-1 max-md:row-start-2 max-md:pl-13">
                                    @switch($statement->status)
                                        @case(UploadStatus::Pending)
                                        @case(UploadStatus::Processing)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-50 dark:bg-white/5 px-2.5 py-1 text-xs font-semibold text-gray-600 dark:text-gray-300 ring-1 ring-gray-200 dark:ring-white/10">
                                                <svg class="size-3.5 animate-spin text-gray-400 dark:text-gray-500" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" /><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" /></svg>
                                                {{ __('Reading…') }}
                                            </span>
                                            @break
                                        @case(UploadStatus::Completed)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 dark:bg-brand-500/10 px-2.5 py-1 text-xs font-semibold text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20">
                                                <x-icon name="check-circle" class="size-3.5" />
                                                {{ __('Balances add up') }}
                                            </span>
                                            @break
                                        @case(UploadStatus::NeedsReview)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 dark:bg-amber-500/10 px-2.5 py-1 text-xs font-semibold text-amber-800 dark:text-amber-200 ring-1 ring-amber-600/20 dark:ring-amber-400/20">
                                                <x-icon name="exclamation-triangle" class="size-3.5" />
                                                {{ __('Needs a look') }}
                                            </span>
                                            @break
                                        @case(UploadStatus::Failed)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 dark:bg-red-500/10 px-2.5 py-1 text-xs font-semibold text-red-700 dark:text-red-300 ring-1 ring-red-600/15 dark:ring-red-400/20">
                                                <x-icon name="exclamation-circle" class="size-3.5" />
                                                {{ __('Couldn’t read') }}
                                            </span>
                                            @break
                                    @endswitch
                                </span>

                                <x-icon name="chevron-right" class="size-4 text-gray-300 dark:text-gray-600 transition group-hover:text-gray-500 dark:group-hover:text-gray-400 max-md:col-start-2 max-md:row-span-2 max-md:row-start-1" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            <p class="flex items-start gap-2 text-xs text-gray-500 dark:text-gray-400">
                <x-icon name="information-circle" class="size-4! text-gray-400 dark:text-gray-500" />
                {{ __('Statements are read by AI, then checked: every row’s balance must follow from the one before, and the totals must match the closing balance.') }}
            </p>
        @endif

        {{-- Upload dialog --}}
        @if ($canOpenUpload)
            <x-dialog show="uploading" :label="__('Upload a statement')" class="max-w-lg!">
                <form
                    x-data="apiForm({
                        url: @js(route('api.v1.businesses.statements.store', $business)),
                        fields: { bank_account: @js($bankAccounts->count() === 1 ? $bankAccounts->first()->ulid : ''), file: null },
                        redirect: @js(route('businesses.statements.show', [$business, '__ID__'])),
                        flash: @js(__('Statement uploaded. We’re reading it now.')),
                    })"
                    @submit.prevent="submit"
                    novalidate
                >
                    <div class="flex items-start justify-between gap-4 px-6 pt-6">
                        <div class="flex items-start gap-4">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20">
                                <x-icon name="document-text" class="size-5" />
                            </span>
                            <div>
                                <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Upload a statement') }}</h2>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('The PDF from your bank’s app or internet banking.') }}</p>
                            </div>
                        </div>
                        <button type="button" @click="uploading = false" class="-mt-1 -mr-2 grid size-8 shrink-0 place-items-center rounded-lg text-gray-400 dark:text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10 hover:text-gray-600 dark:hover:text-gray-200">
                            <x-icon name="x-mark" class="size-4" />
                            <span class="sr-only">{{ __('Close') }}</span>
                        </button>
                    </div>

                    <div class="flex flex-col gap-5 px-6 py-6">
                        {{-- Account --}}
                        <div class="flex flex-col gap-2">
                            <label for="bank_account" class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ __('Account') }}</label>
                            <div class="relative">
                                <select
                                    id="bank_account"
                                    x-model="form.bank_account"
                                    @change="delete errors.bank_account"
                                    aria-describedby="bank_account-error"
                                    :class="hasError('bank_account') && 'border-red-400! focus:border-red-500! focus:ring-red-500/10!'"
                                    class="{{ $pickerClasses }}"
                                >
                                    <option value="" disabled>{{ __('Choose the account') }}</option>
                                    @foreach ($bankAccounts as $bankAccount)
                                        <option value="{{ $bankAccount->ulid }}">{{ $bankAccount->bank->displayName() }} · {{ $bankAccount->formattedAccountNumber() }} · {{ $bankAccount->account_name }}</option>
                                    @endforeach
                                </select>
                                <x-icon name="chevron-up-down" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" />
                            </div>
                            <p id="bank_account-error" x-cloak x-show="hasError('bank_account')" class="flex items-start gap-1.5 text-sm text-red-600 dark:text-red-400">
                                <x-icon name="exclamation-circle" class="mt-px size-4" />
                                <span x-text="errors.bank_account"></span>
                            </p>
                        </div>

                        {{-- File: click or drop --}}
                        <div x-data="{ dragging: false }" class="flex flex-col gap-2">
                            <span id="file-label" class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ __('Statement PDF') }}</span>
                            <label
                                for="file"
                                @dragover.prevent="dragging = true"
                                @dragleave.prevent="dragging = false"
                                @drop.prevent="dragging = false; form.file = $event.dataTransfer.files[0] ?? null; delete errors.file"
                                :class="{
                                    'border-brand-600 bg-brand-50/60 dark:bg-brand-500/10': dragging,
                                    'border-red-400 bg-red-50/30 dark:bg-red-500/5': ! dragging && hasError('file'),
                                    'border-gray-300 dark:border-white/15 bg-gray-50/60 dark:bg-white/[0.03] hover:border-gray-400 dark:hover:border-white/25 hover:bg-gray-50 dark:hover:bg-white/5': ! dragging && ! hasError('file'),
                                }"
                                class="flex cursor-pointer flex-col items-center gap-2 rounded-xl border border-dashed px-4 py-7 text-center transition focus-within:ring-4 focus-within:ring-brand-600/15 dark:focus-within:ring-brand-400/20"
                            >
                                <input
                                    id="file"
                                    type="file"
                                    accept="application/pdf,.pdf"
                                    class="sr-only"
                                    aria-labelledby="file-label"
                                    aria-describedby="file-error"
                                    @change="form.file = $event.target.files[0] ?? null; delete errors.file"
                                >
                                <template x-if="! form.file">
                                    <span class="flex flex-col items-center gap-2">
                                        <span class="grid size-10 place-items-center rounded-full bg-white dark:bg-gray-900 text-gray-500 dark:text-gray-400 shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
                                            <x-icon name="arrow-up-tray" class="size-5" />
                                        </span>
                                        <span class="text-sm text-gray-600 dark:text-gray-300"><span class="font-semibold text-brand-700 dark:text-brand-400">{{ __('Choose a file') }}</span> {{ __('or drag it here') }}</span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ __('PDF, up to :size MB', ['size' => $maxMegabytes]) }}</span>
                                    </span>
                                </template>
                                <template x-if="form.file">
                                    <span class="flex max-w-full items-center gap-3 rounded-lg bg-white dark:bg-gray-900 px-3 py-2.5 text-left shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
                                        <x-icon name="document-text" class="size-5 shrink-0 text-brand-700 dark:text-brand-400" />
                                        <span class="min-w-0">
                                            <span class="block truncate text-sm font-semibold text-gray-950 dark:text-white" x-text="form.file.name"></span>
                                            <span class="block text-xs text-gray-500 dark:text-gray-400" x-text="(form.file.size / 1048576).toFixed(1) + ' MB · ' + @js(__('Click to change'))"></span>
                                        </span>
                                    </span>
                                </template>
                            </label>
                            <p id="file-error" x-cloak x-show="hasError('file')" class="flex items-start gap-1.5 text-sm text-red-600 dark:text-red-400">
                                <x-icon name="exclamation-circle" class="mt-px size-4 shrink-0" />
                                <span x-text="errors.file"></span>
                            </p>
                        </div>

                        <ul class="flex flex-col gap-2.5 rounded-xl bg-gray-50 dark:bg-white/5 p-4 text-sm text-gray-600 dark:text-gray-300 ring-1 ring-gray-100 dark:ring-white/10">
                            <li class="flex gap-2.5">
                                <x-icon name="lock-closed" class="mt-0.5 size-4 shrink-0 text-gray-400 dark:text-gray-500" />
                                {{ __('Locked with a password? Open it, save a copy without the password, and upload that.') }}
                            </li>
                            <li class="flex gap-2.5">
                                <x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-gray-400 dark:text-gray-500" />
                                {{ __('Reading takes about a minute. You can leave the page while it works.') }}
                            </li>
                            @if ($uploadsPerMonth !== null)
                                <li class="flex gap-2.5">
                                    <x-icon name="document-text" class="mt-0.5 size-4 shrink-0 text-gray-400 dark:text-gray-500" />
                                    {{ trans_choice('This uses 1 of your :count monthly upload. Statements we can’t read don’t count.|This uses 1 of your :count monthly uploads. Statements we can’t read don’t count.', $uploadsPerMonth) }}
                                </li>
                            @endif
                        </ul>

                        <p x-cloak x-show="message" x-text="message" role="alert" class="text-sm text-red-600 dark:text-red-400"></p>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-gray-100 dark:border-white/10 bg-gray-50/70 dark:bg-white/[0.03] px-6 py-4 sm:flex-row sm:justify-end">
                        <button type="button" @click="uploading = false" class="{{ $secondaryButton }}">{{ __('Cancel') }}</button>
                        <button type="submit" :disabled="submitting" class="{{ $primaryButton }}">
                            <svg x-cloak x-show="submitting" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                            </svg>
                            <x-icon x-show="! submitting" name="arrow-up-tray" class="size-4" />
                            <span x-text="submitting ? @js(__('Uploading…')) : @js(__('Upload and read'))">{{ __('Upload and read') }}</span>
                        </button>
                    </div>
                </form>
            </x-dialog>
        @endif
    </div>
</x-layouts.app>
