@php
    $subtleButton = 'inline-flex h-9 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-gray-600 dark:text-gray-300 transition hover:bg-gray-100 dark:hover:bg-white/10 hover:text-gray-950 dark:hover:text-white disabled:opacity-60';
    $dangerButton = 'inline-flex h-9 items-center rounded-lg bg-red-600 px-3 text-sm font-semibold text-white shadow-xs transition hover:bg-red-700 disabled:opacity-60';
    $secondaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-white dark:bg-gray-900 px-4 text-sm font-semibold text-gray-700 dark:text-gray-200 shadow-xs ring-1 ring-gray-300 dark:ring-white/15 transition hover:bg-gray-50 dark:hover:bg-white/5';
    $primaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 dark:bg-brand-600 px-4 text-sm font-semibold text-white shadow-[inset_0_1px_0_0_rgb(255_255_255/0.14),0_1px_2px_0_rgb(0_0_0/0.1)] ring-1 ring-brand-800 dark:ring-brand-500 transition hover:bg-brand-800 dark:hover:bg-brand-500 disabled:opacity-60';
    $pickerButton = 'flex h-11 w-full items-center gap-3 rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 pr-10 pl-3 text-left text-base shadow-xs transition hover:border-gray-400 dark:hover:border-white/25 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 dark:focus:ring-brand-400/20 focus:outline-none';
@endphp

<x-layouts.app :title="__('Bank accounts')" :business="$business" :eyebrow="$business->name">
    <x-slot:description>
        {{ __('The accounts your customers pay into. We use them to read your statements and confirm payments.') }}
    </x-slot:description>

    @if ($canManageBankAccounts && $bankAccounts->isNotEmpty())
        <x-slot:actions>
            <button type="button" x-data @click="$dispatch('open-add-account')" class="{{ $primaryButton }}">
                <x-icon name="plus" class="size-4" />
                {{ __('Add account') }}
            </button>
        </x-slot:actions>
    @endif

    <div
        x-data="{ adding: @js($openAddOnLoad) }"
        @open-add-account.window="adding = true"
        @keydown.escape.window="adding = false"
        class="flex flex-col gap-6"
    >
        @if ($bankAccounts->isEmpty())
            {{-- Empty state --}}
            <section class="flex flex-col items-center gap-4 rounded-2xl bg-white dark:bg-gray-900 px-6 py-16 text-center shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
                <span class="grid size-14 place-items-center rounded-2xl bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20">
                    <x-icon name="building-library" class="size-7" />
                </span>
                <div class="flex max-w-sm flex-col gap-1">
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Add the accounts your customers pay into') }}</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $canManageBankAccounts
                            ? __('Add each business account once. You’ll upload its statements and check payments against it.')
                            : __('No bank accounts yet. The owner or your accountant can add them.') }}
                    </p>
                </div>
                @if ($canManageBankAccounts)
                    <button type="button" @click="adding = true" class="{{ $primaryButton }} mt-1">
                        <x-icon name="plus" class="size-4" />
                        {{ __('Add your first account') }}
                    </button>
                @endif
            </section>
        @else
            {{-- Accounts --}}
            <section class="overflow-hidden rounded-2xl bg-white dark:bg-gray-900 shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
                <div class="flex items-center justify-between gap-3 border-b border-gray-100 dark:border-white/10 px-5 py-4">
                    <h2 class="flex items-center gap-2 text-base font-semibold text-gray-950 dark:text-white">
                        {{ __('Accounts') }}
                        <span class="rounded-full bg-gray-100 dark:bg-white/10 px-2 py-0.5 text-xs font-semibold text-gray-600 dark:text-gray-300 tabular-nums">{{ $bankAccounts->count() }}</span>
                    </h2>
                </div>

                <div class="hidden grid-cols-[minmax(0,1fr)_10rem_12rem_10rem] gap-4 border-b border-gray-100 dark:border-white/10 bg-gray-50/60 dark:bg-white/[0.03] px-5 py-2.5 text-xs font-medium text-gray-500 dark:text-gray-400 md:grid">
                    <span>{{ __('Account') }}</span>
                    <span>{{ __('Account number') }}</span>
                    <span>{{ __('Statements') }}</span>
                    <span class="sr-only">{{ __('Actions') }}</span>
                </div>

                <ul class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($bankAccounts as $bankAccount)
                        @php
                            $bank = $bankAccount->bank;
                            $accountUrl = route('api.v1.businesses.bank-accounts.update', [$business, $bankAccount]);
                        @endphp

                        <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-3 px-5 py-4 md:grid-cols-[minmax(0,1fr)_10rem_12rem_10rem]">
                            {{-- Account --}}
                            <div class="flex min-w-0 items-center gap-3">
                                <x-bank-logo :bank="$bank" />
                                <div class="min-w-0">
                                    <p class="flex items-center gap-2 text-sm font-semibold text-gray-950 dark:text-white">
                                        <span class="truncate">{{ $bankAccount->account_name }}</span>
                                        @if ($bankAccount->isNameVerified())
                                            <span class="inline-flex shrink-0 items-center gap-1 rounded-md bg-brand-50 dark:bg-brand-500/10 px-1.5 py-0.5 text-[0.7rem] font-semibold text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/20 dark:ring-brand-400/20" title="{{ __(':bank confirmed this account belongs to :name.', ['bank' => $bank->displayName(), 'name' => $bankAccount->verified_account_name]) }}">
                                                <x-icon name="check" class="size-3!" stroke-width="3" />
                                                <span class="max-sm:sr-only">{{ __('Verified') }}</span>
                                            </span>
                                        @endif
                                        @if ($bankAccount->currency !== 'NGN')
                                            <span class="shrink-0 rounded-md bg-sky-50 dark:bg-sky-500/10 px-1.5 py-0.5 text-[0.7rem] font-semibold text-sky-700 dark:text-sky-300 ring-1 ring-sky-600/20 dark:ring-sky-400/20" title="{{ __('This account holds :currency.', ['currency' => $bankAccount->currency]) }}">{{ $bankAccount->currency }}</span>
                                        @endif
                                    </p>
                                    <p class="truncate text-sm text-gray-500 dark:text-gray-400">{{ $bank->displayName() }}</p>
                                </div>
                            </div>

                            {{-- Account number, click to copy --}}
                            <div x-data="{ copied: false }" class="max-md:col-start-1 max-md:row-start-2 max-md:pl-13">
                                <button
                                    type="button"
                                    @click="navigator.clipboard.writeText(@js($bankAccount->account_number)).then(() => { copied = true; setTimeout(() => copied = false, 1500) })"
                                    class="group inline-flex items-center gap-2 rounded-md text-sm font-medium text-gray-950 dark:text-white tabular-nums tracking-wide focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                    title="{{ __('Copy account number') }}"
                                >
                                    <span>{{ $bankAccount->formattedAccountNumber() }}</span>
                                    <span x-show="! copied" class="text-xs font-semibold text-gray-400 dark:text-gray-500 opacity-0 transition group-hover:opacity-100 group-focus-visible:opacity-100">{{ __('Copy') }}</span>
                                    <span x-cloak x-show="copied" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-700 dark:text-brand-400" role="status">
                                        <x-icon name="check" class="size-3.5" stroke-width="2.5" />
                                        {{ __('Copied') }}
                                    </span>
                                </button>
                            </div>

                            {{-- Statements --}}
                            <div class="hidden md:block">
                                @if ($bank->supportsStatementImport())
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 dark:bg-brand-500/10 px-2.5 py-1 text-xs font-semibold text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20">
                                        <x-icon name="check-circle" class="size-3.5" />
                                        {{ __('Ready to upload') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-50 dark:bg-white/5 px-2.5 py-1 text-xs font-semibold text-gray-600 dark:text-gray-300 ring-1 ring-gray-200 dark:ring-white/10" title="{{ __('Only naira statements can be read for now.') }}">
                                        <x-icon name="clock" class="size-3.5 text-gray-400 dark:text-gray-500" />
                                        {{ __('Naira only for now') }}
                                    </span>
                                @endif
                            </div>

                            {{-- Actions --}}
                            <div class="flex justify-end max-md:col-start-2 max-md:row-span-2 max-md:row-start-1">
                                @if ($canManageBankAccounts)
                                    <div class="flex items-start gap-1">
                                        <div x-data="{ renaming: false }" @keydown.escape.window="renaming = false">
                                            <button type="button" @click="renaming = true" class="{{ $subtleButton }}">{{ __('Rename') }}</button>

                                            <x-dialog show="renaming" :label="__('Rename account')" class="max-w-md!">
                                                <form
                                                    x-data="apiForm({
                                                        url: @js($accountUrl),
                                                        method: 'PATCH',
                                                        fields: { account_name: @js($bankAccount->account_name) },
                                                        flash: @js(__('Account renamed to :account_name.')),
                                                    })"
                                                    x-init="$watch('renaming', (open) => open ? $nextTick(() => $refs.renameInput.select()) : (form.account_name = @js($bankAccount->account_name), errors = {}))"
                                                    @submit.prevent="submit"
                                                    novalidate
                                                >
                                                    <div class="flex flex-col gap-5 p-6">
                                                        <div class="flex flex-col gap-1">
                                                            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Rename account') }}</h2>
                                                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __(':bank · :number', ['bank' => $bank->displayName(), 'number' => $bankAccount->formattedAccountNumber()]) }}</p>
                                                        </div>

                                                        <x-form.input name="account_name" model="form.account_name" :label="__('Account name')" :hint="__('To change the bank or number, remove this account and add the right one.')" autocomplete="off" x-ref="renameInput" />
                                                        <p x-cloak x-show="message" x-text="message" role="alert" class="-mt-3 text-sm text-red-600 dark:text-red-400"></p>
                                                    </div>

                                                    <div class="flex flex-col-reverse gap-3 border-t border-gray-100 dark:border-white/10 bg-gray-50/70 dark:bg-white/[0.03] px-6 py-4 sm:flex-row sm:justify-end">
                                                        <button type="button" @click="renaming = false" class="{{ $secondaryButton }}">{{ __('Cancel') }}</button>
                                                        <button type="submit" :disabled="submitting" class="{{ $primaryButton }}">
                                                            <span x-text="submitting ? @js(__('Saving…')) : @js(__('Save'))">{{ __('Save') }}</span>
                                                        </button>
                                                    </div>
                                                </form>
                                            </x-dialog>
                                        </div>

                                        <div x-data="apiAction({ url: @js($accountUrl), method: 'DELETE', confirm: true, flash: @js(__(':name was removed.', ['name' => $bankAccount->account_name])) })" class="flex flex-col items-end">
                                            <div class="flex items-center gap-1.5">
                                                <button type="button" x-show="! confirming" @click="run()" class="{{ $subtleButton }} hover:text-red-600!">{{ __('Remove') }}</button>
                                                <template x-if="confirming">
                                                    <span class="flex items-center gap-1.5">
                                                        <button type="button" @click="cancel()" class="{{ $subtleButton }}">{{ __('Keep') }}</button>
                                                        <button type="button" @click="run()" :disabled="busy" class="{{ $dangerButton }}">{{ __('Remove') }}</button>
                                                    </span>
                                                </template>
                                            </div>
                                            <p x-cloak x-show="error" x-text="error" class="mt-1.5 text-right text-sm text-red-600 dark:text-red-400" role="alert"></p>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Notes --}}
        <div class="flex items-start gap-3 rounded-2xl bg-gray-50 dark:bg-white/5 px-5 py-4 ring-1 ring-gray-200/70 dark:ring-white/10">
            <x-icon name="information-circle" class="mt-px size-5 shrink-0 text-gray-400 dark:text-gray-500" />
            <p class="text-sm text-gray-600 dark:text-gray-300">
                {{ __('Removing an account keeps its transactions, and they still count toward your turnover. Add the account again at any time to bring it back.') }}
                @unless ($canManageBankAccounts)
                    {{ __('Need an account added or changed? Ask the owner or your accountant.') }}
                @endunless
            </p>
        </div>

        {{-- Add dialog --}}
        @if ($canManageBankAccounts)
            <x-dialog show="adding" :label="__('Add a bank account')" class="max-w-lg!">
                <form
                    x-data="apiForm({
                        url: @js(route('api.v1.businesses.bank-accounts.store', $business)),
                        fields: { bank: '', account_number: '', account_name: @js($business->name) },
                        flash: @js(__(':account_name was added.')),
                    })"
                    @submit.prevent="submit"
                    novalidate
                >
                    <div class="flex items-start justify-between gap-4 px-6 pt-6">
                        <div class="flex items-start gap-4">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20">
                                <x-icon name="building-library" class="size-5" />
                            </span>
                            <div>
                                <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Add a bank account') }}</h2>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Use the account your customers pay into.') }}</p>
                            </div>
                        </div>
                        <button type="button" @click="adding = false" class="-mt-1 -mr-2 grid size-8 shrink-0 place-items-center rounded-lg text-gray-400 dark:text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10 hover:text-gray-600 dark:hover:text-gray-200">
                            <x-icon name="x-mark" class="size-4" />
                            <span class="sr-only">{{ __('Close') }}</span>
                        </button>
                    </div>

                    <div class="flex flex-col gap-5 px-6 py-6">
                        {{-- Searchable bank picker: popular banks first, then all banks A–Z --}}
                        <div
                            x-data="{
                                open: false,
                                query: '',
                                highlighted: 0,
                                banks: @js($banks),
                                get selected() {
                                    return this.banks.find((bank) => bank.id === form.bank) ?? null;
                                },
                                get results() {
                                    const query = this.query.trim().toLowerCase();

                                    return query === ''
                                        ? this.banks
                                        : this.banks.filter((bank) => (bank.name + ' ' + bank.full_name + ' ' + bank.code).toLowerCase().includes(query));
                                },
                                isFirstOfAll(index) {
                                    return this.query.trim() === '' && ! this.results[index].is_popular && (index === 0 || this.results[index - 1].is_popular);
                                },
                                show() {
                                    this.open = true;
                                    this.highlighted = Math.max(0, this.results.findIndex((bank) => bank.id === form.bank));
                                    this.$nextTick(() => { this.$refs.bankSearch.focus(); this.scrollToHighlighted(); });
                                },
                                hide() {
                                    this.open = false;
                                    this.query = '';
                                    this.$refs.bankTrigger.focus();
                                },
                                choose(bank) {
                                    form.bank = bank.id;
                                    delete errors.bank;
                                    this.hide();
                                },
                                move(step) {
                                    if (this.results.length === 0) return;
                                    this.highlighted = (this.highlighted + step + this.results.length) % this.results.length;
                                    this.$nextTick(() => this.scrollToHighlighted());
                                },
                                scrollToHighlighted() {
                                    this.$refs.bankList?.querySelector('[data-highlighted]')?.scrollIntoView({ block: 'nearest' });
                                },
                            }"
                            x-init="$watch('adding', (open) => open && $nextTick(() => $refs.bankTrigger.focus())); adding && $nextTick(() => $refs.bankTrigger.focus())"
                            x-effect="query; highlighted = 0"
                            @click.outside="open && (open = false, query = '')"
                            class="relative flex flex-col gap-2"
                        >
                            <span id="bank-label" class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ __('Bank') }}</span>

                            <button
                                type="button"
                                x-ref="bankTrigger"
                                @click="open ? hide() : show()"
                                @keydown.arrow-down.prevent="show()"
                                aria-haspopup="listbox"
                                :aria-expanded="open"
                                aria-labelledby="bank-label"
                                aria-describedby="bank-error"
                                :class="hasError('bank') && 'border-red-400! focus:border-red-500! focus:ring-red-500/10!'"
                                class="{{ $pickerButton }} relative"
                            >
                                <template x-if="selected">
                                    <span class="flex min-w-0 items-center gap-3">
                                        <template x-if="selected.logo_url">
                                            <img :src="selected.logo_url" alt="" class="size-6 shrink-0 rounded-md bg-white dark:bg-gray-900 object-cover ring-1 ring-gray-200 dark:ring-white/10">
                                        </template>
                                        <template x-if="! selected.logo_url">
                                            <span :class="selected.badge_colour" class="grid size-6 shrink-0 place-items-center rounded-md text-[0.55rem] font-bold text-white" x-text="selected.initials"></span>
                                        </template>
                                        <span class="truncate text-gray-950 dark:text-white" x-text="selected.name"></span>
                                        <span x-show="selected.currency !== 'NGN'" class="shrink-0 rounded-md bg-sky-50 dark:bg-sky-500/10 px-1.5 py-0.5 text-[0.7rem] font-semibold text-sky-700 dark:text-sky-300 ring-1 ring-sky-600/20 dark:ring-sky-400/20" x-text="selected.currency"></span>
                                    </span>
                                </template>
                                <span x-show="! selected" class="text-gray-400 dark:text-gray-500">{{ __('Choose a bank') }}</span>
                                <x-icon name="chevron-up-down" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" />
                            </button>

                            <p id="bank-error" x-cloak x-show="hasError('bank')" class="flex items-start gap-1.5 text-sm text-red-600 dark:text-red-400">
                                <x-icon name="exclamation-circle" class="mt-px size-4" />
                                <span x-text="errors.bank"></span>
                            </p>
                            <p x-cloak x-show="selected && selected.currency !== 'NGN'" class="text-sm text-gray-500 dark:text-gray-400" x-text="selected && @js(__('This account holds :currency, not naira.')).replace(':currency', selected.currency)"></p>

                            <div
                                x-cloak
                                x-show="open"
                                x-transition.origin.top
                                @keydown.escape.stop.prevent="hide()"
                                class="overflow-hidden rounded-xl bg-white dark:bg-gray-900 shadow-lg ring-1 ring-gray-200 dark:ring-white/10"
                            >
                                <div class="relative border-b border-gray-100 dark:border-white/10">
                                    <svg class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                                    <input
                                        type="search"
                                        x-ref="bankSearch"
                                        x-model="query"
                                        @keydown.arrow-down.prevent="move(1)"
                                        @keydown.arrow-up.prevent="move(-1)"
                                        @keydown.enter.prevent="results[highlighted] && choose(results[highlighted])"
                                        placeholder="{{ __('Search :count banks', ['count' => $banks->count()]) }}"
                                        aria-label="{{ __('Search banks') }}"
                                        aria-controls="bank-options"
                                        autocomplete="off"
                                        class="block h-11 w-full border-0 bg-transparent pr-3 pl-10 text-sm text-gray-950 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:ring-0 focus:outline-none"
                                    >
                                </div>

                                <ul id="bank-options" x-ref="bankList" role="listbox" aria-labelledby="bank-label" class="max-h-72 overflow-y-auto overscroll-contain py-1.5">
                                    <template x-if="query.trim() === '' && banks.some((bank) => bank.is_popular)">
                                        <li class="px-3.5 pt-1.5 pb-1 text-[0.7rem] font-semibold tracking-wider text-gray-400 dark:text-gray-500 uppercase" role="presentation">{{ __('Popular') }}</li>
                                    </template>

                                    <template x-for="(bank, index) in results" :key="bank.id">
                                        <li role="presentation">
                                            <p x-show="isFirstOfAll(index)" class="mt-1.5 border-t border-gray-100 dark:border-white/10 px-3.5 pt-3 pb-1 text-[0.7rem] font-semibold tracking-wider text-gray-400 dark:text-gray-500 uppercase">{{ __('All banks') }}</p>
                                            <button
                                                type="button"
                                                role="option"
                                                :aria-selected="form.bank === bank.id"
                                                :data-highlighted="index === highlighted ? true : null"
                                                @click="choose(bank)"
                                                @mousemove="highlighted = index"
                                                :class="index === highlighted ? 'bg-gray-50 dark:bg-white/5' : ''"
                                                class="flex w-full items-center gap-3 px-3.5 py-2 text-left"
                                                tabindex="-1"
                                            >
                                                <template x-if="bank.logo_url">
                                                    <img :src="bank.logo_url" alt="" loading="lazy" class="size-7 shrink-0 rounded-lg bg-white dark:bg-gray-900 object-cover ring-1 ring-gray-200 dark:ring-white/10">
                                                </template>
                                                <template x-if="! bank.logo_url">
                                                    <span :class="bank.badge_colour" class="grid size-7 shrink-0 place-items-center rounded-lg text-[0.6rem] font-bold text-white" x-text="bank.initials"></span>
                                                </template>
                                                <span class="min-w-0 flex-1">
                                                    <span class="block truncate text-sm font-medium text-gray-950 dark:text-white" x-text="bank.name"></span>
                                                    <span x-show="bank.full_name !== bank.name" class="block truncate text-xs text-gray-500 dark:text-gray-400" x-text="bank.full_name"></span>
                                                </span>
                                                <span x-show="bank.currency !== 'NGN'" class="shrink-0 rounded-md bg-sky-50 dark:bg-sky-500/10 px-1.5 py-0.5 text-[0.7rem] font-semibold text-sky-700 dark:text-sky-300 ring-1 ring-sky-600/20 dark:ring-sky-400/20" x-text="bank.currency"></span>
                                                <x-icon name="check" x-show="form.bank === bank.id" class="size-4 shrink-0 text-brand-700 dark:text-brand-400" stroke-width="2.5" />
                                            </button>
                                        </li>
                                    </template>

                                    <li x-show="results.length === 0" class="px-3.5 py-8 text-center" role="presentation">
                                        <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('No bank matches your search') }}</p>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Try the bank’s short name, like “GTBank” or “OPay”.') }}</p>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div x-data="bankAccountNameCheck({ url: @js(route('api.v1.businesses.bank-accounts.lookup', $business)) })" class="flex flex-col gap-5">
                            <div class="flex flex-col">
                                <x-form.input name="account_number" model="form.account_number" :label="__('Account number')" placeholder="0123456789" inputmode="numeric" autocomplete="off" maxlength="13" class="tabular-nums tracking-wide" />

                                {{-- What the bank says about the number --}}
                                <div aria-live="polite" :class="(checking || check) && 'mt-2.5'">
                                    <p x-cloak x-show="checking" class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                                        <svg class="size-4 animate-spin text-gray-400 dark:text-gray-500" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                                            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                        </svg>
                                        {{ __('Checking the name with the bank…') }}
                                    </p>

                                    <div x-cloak x-show="check?.status === 'verified'" class="flex items-start gap-3 rounded-lg bg-brand-50 dark:bg-brand-500/10 px-3.5 py-3 ring-1 ring-brand-600/20 dark:ring-brand-400/20">
                                        <x-icon name="check-circle" class="mt-px size-5 shrink-0 text-brand-700 dark:text-brand-400" />
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold break-words text-gray-950 dark:text-white" x-text="check?.account_name"></p>
                                            <p class="text-sm text-brand-800 dark:text-brand-300" x-text="check?.message"></p>
                                        </div>
                                    </div>

                                    <div x-cloak x-show="check?.status === 'not_found'" class="flex items-start gap-3 rounded-lg bg-amber-50 dark:bg-amber-500/10 px-3.5 py-3 ring-1 ring-amber-600/20 dark:ring-amber-400/20">
                                        <x-icon name="exclamation-circle" class="mt-px size-5 shrink-0 text-amber-600 dark:text-amber-400" />
                                        <p class="text-sm text-amber-900 dark:text-amber-200" x-text="check?.message"></p>
                                    </div>

                                    <p x-cloak x-show="check?.status === 'skipped' || check?.status === 'unavailable'" class="flex items-start gap-2 text-sm text-gray-500 dark:text-gray-400">
                                        <x-icon name="information-circle" class="mt-px size-4 shrink-0 text-gray-400 dark:text-gray-500" />
                                        <span x-text="check?.message"></span>
                                    </p>
                                </div>
                            </div>

                            <x-form.input name="account_name" model="form.account_name" :label="__('Account name')" :hint="__('As it appears on your bank statement. You can change it.')" autocomplete="off" x-on:input="nameEdited = true" />
                        </div>

                        <p x-cloak x-show="message" x-text="message" role="alert" class="text-sm text-red-600 dark:text-red-400"></p>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-gray-100 dark:border-white/10 bg-gray-50/70 dark:bg-white/[0.03] px-6 py-4 sm:flex-row sm:justify-end">
                        <button type="button" @click="adding = false" class="{{ $secondaryButton }}">{{ __('Cancel') }}</button>
                        <button type="submit" :disabled="submitting" class="{{ $primaryButton }}">
                            <svg x-cloak x-show="submitting" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                            </svg>
                            <x-icon x-show="! submitting" name="plus" class="size-4" />
                            <span x-text="submitting ? @js(__('Adding…')) : @js(__('Add account'))">{{ __('Add account') }}</span>
                        </button>
                    </div>
                </form>
            </x-dialog>
        @endif
    </div>
</x-layouts.app>
