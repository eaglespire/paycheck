@php
    $months = collect(range(1, 12))->mapWithKeys(fn (int $month) => [$month => now()->setDate(2000, $month, 1)->translatedFormat('F')]);
    $searchIndex = $clients->map(fn ($client) => mb_strtolower($client->name.' '.$client->owner()?->name.' '.$client->owner()?->email))->values();
    $practiceHasPlan = $business->subscription?->hasAccess() ?? false;
    $paidByPractice = $clients->filter(fn ($client) => ! ($client->subscription?->hasAccess() ?? false) && $client->isCoveredByPractice())->count();
    $withoutPlan = $clients->reject->hasActiveSubscription()->count();
    $waitingRequests = $linkRequests->filter(fn ($linkRequest) => $linkRequest->isOpen())->count();
    $tabClasses = 'inline-flex h-8 items-center gap-2 rounded-md px-3 text-sm font-semibold transition';

    $subtleButton = 'inline-flex h-9 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-gray-600 dark:text-gray-300 transition hover:bg-gray-100 dark:hover:bg-white/10 hover:text-gray-950 dark:hover:text-white disabled:opacity-60';
    $secondaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-white dark:bg-gray-900 px-4 text-sm font-semibold text-gray-700 dark:text-gray-200 shadow-xs ring-1 ring-gray-300 dark:ring-white/15 transition hover:bg-gray-50 dark:hover:bg-white/5';
    $primaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 dark:bg-brand-600 px-4 text-sm font-semibold text-white shadow-[inset_0_1px_0_0_rgb(255_255_255/0.14),0_1px_2px_0_rgb(0_0_0/0.1)] ring-1 ring-brand-800 dark:ring-brand-500 transition hover:bg-brand-800 dark:hover:bg-brand-500 disabled:opacity-60';
    $dangerButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-red-600 px-4 text-sm font-semibold text-white shadow-xs transition hover:bg-red-700 disabled:opacity-60';
@endphp

<x-layouts.app :title="__('Clients')" :business="$business" :eyebrow="$business->name">
    <x-slot:description>
        {{ __('The businesses whose books :practice keeps. Everyone in your firm can work in each one as its accountant.', ['practice' => $business->name]) }}
    </x-slot:description>

    @if ($canManageClients && ($clients->isNotEmpty() || $linkRequests->isNotEmpty()))
        <x-slot:actions>
            <button type="button" x-data @click="$dispatch('open-add-client')" class="{{ $primaryButton }}">
                <x-icon name="plus" class="size-4" />
                {{ __('Add client') }}
            </button>
        </x-slot:actions>
    @endif

    <div
        x-data="{
            adding: @js($canManageClients && $openAddOnLoad),
            addMode: 'new',
            tab: @js($openTab),
            search: '',
            searchIndex: @js($searchIndex),
            matches(text) {
                return text.includes(this.search.trim().toLowerCase());
            },
            get visibleClients() {
                return this.searchIndex.filter((text) => this.matches(text)).length;
            },
        }"
        @open-add-client.window="adding = true"
        @keydown.escape.window="adding = false"
        class="flex flex-col gap-6"
    >
        @if ($clients->isEmpty() && $linkRequests->isEmpty())
            <section class="flex flex-col items-center gap-4 rounded-2xl bg-white dark:bg-gray-900 px-6 py-16 text-center shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
                <span class="grid size-14 place-items-center rounded-2xl bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20">
                    <x-icon name="briefcase" class="size-7" />
                </span>
                <div class="flex max-w-md flex-col gap-1">
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('No clients yet') }}</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $canManageClients
                            ? __('Add the businesses whose books you keep: set up a new one yourself, or ask the owner of a business already on Paycheck to link it.')
                            : __('Clients your firm adds will appear here.') }}
                    </p>
                </div>
                @if ($canManageClients)
                    <button type="button" @click="adding = true" class="{{ $primaryButton }} mt-1">
                        <x-icon name="plus" class="size-4" />
                        {{ __('Add your first client') }}
                    </button>
                @endif
            </section>
        @else
            {{-- Summary --}}
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                <x-stat-tile :label="__('Clients')" icon="briefcase">
                    <p class="text-3xl font-semibold tracking-tight text-gray-950 dark:text-white tabular-nums">{{ $clients->count() }}</p>
                </x-stat-tile>

                <x-stat-tile :label="__('On your plan')" icon="credit-card">
                    <p class="text-3xl font-semibold tracking-tight text-gray-950 dark:text-white tabular-nums">{{ $paidByPractice }}</p>
                </x-stat-tile>

                <x-stat-tile :label="__('Read-only')" icon="lock-closed" class="col-span-2 sm:col-span-1">
                    <div class="flex items-end justify-between gap-3">
                        <p class="text-3xl font-semibold tracking-tight text-gray-950 dark:text-white tabular-nums">{{ $withoutPlan }}</p>
                        @if ($withoutPlan > 0 && ! $practiceHasPlan)
                            <span class="rounded-full bg-amber-50 dark:bg-amber-500/10 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:text-amber-400 ring-1 ring-amber-200 dark:ring-amber-400/20">{{ __('Your plan has ended') }}</span>
                        @endif
                    </div>
                </x-stat-tile>
            </div>

            {{-- Clients --}}
            <section class="overflow-hidden rounded-2xl bg-white dark:bg-gray-900 shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
                <div class="flex flex-col gap-3 border-b border-gray-100 dark:border-white/10 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex w-fit items-center gap-1 rounded-lg bg-gray-100 dark:bg-white/10 p-1" role="tablist">
                        <button type="button" role="tab" @click="tab = 'clients'" :aria-selected="tab === 'clients'"
                            :class="tab === 'clients' ? 'bg-white dark:bg-gray-900 text-gray-950 dark:text-white shadow-xs ring-1 ring-gray-200 dark:ring-white/10' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-white'"
                            class="{{ $tabClasses }}">
                            {{ __('Clients') }}
                            <span class="rounded-full bg-gray-200/70 dark:bg-white/15 px-1.5 text-xs text-gray-600 dark:text-gray-300 tabular-nums">{{ $clients->count() }}</span>
                        </button>
                        <button type="button" role="tab" @click="tab = 'requests'" :aria-selected="tab === 'requests'"
                            :class="tab === 'requests' ? 'bg-white dark:bg-gray-900 text-gray-950 dark:text-white shadow-xs ring-1 ring-gray-200 dark:ring-white/10' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-white'"
                            class="{{ $tabClasses }}">
                            {{ __('Requests') }}
                            <span class="rounded-full bg-gray-200/70 dark:bg-white/15 px-1.5 text-xs text-gray-600 dark:text-gray-300 tabular-nums">{{ $waitingRequests }}</span>
                        </button>
                    </div>

                    <label x-show="tab === 'clients'" class="relative block sm:w-64">
                        <span class="sr-only">{{ __('Search clients') }}</span>
                        <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                        <input type="search" x-model="search" placeholder="{{ __('Search by business or owner') }}"
                            class="block h-9 w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 pr-3 pl-9 text-sm text-gray-950 dark:text-white shadow-xs transition placeholder:text-gray-400 dark:placeholder:text-gray-500 hover:border-gray-400 dark:hover:border-white/25 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 dark:focus:ring-brand-400/20 focus:outline-none">
                    </label>
                </div>

                <div x-show="tab === 'clients'" role="tabpanel">
                @if ($clients->isEmpty())
                    <div class="flex flex-col items-center gap-1 px-5 py-12 text-center">
                        <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('No clients yet') }}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Businesses appear here once their owner accepts your request.') }}</p>
                    </div>
                @else
                <div class="hidden grid-cols-[minmax(0,1fr)_12rem_9rem_10rem] gap-4 border-b border-gray-100 dark:border-white/10 bg-gray-50/60 dark:bg-white/[0.03] px-5 py-2.5 text-xs font-medium text-gray-500 dark:text-gray-400 md:grid">
                    <span>{{ __('Business') }}</span>
                    <span>{{ __('Plan') }}</span>
                    <span>{{ __('Client since') }}</span>
                    <span class="sr-only">{{ __('Actions') }}</span>
                </div>

                <ul class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($clients as $index => $client)
                        @php
                            $owner = $client->owner();
                            $hasOwnPlan = $client->subscription?->hasAccess() ?? false;
                        @endphp

                        <li x-show="matches(searchIndex[{{ $index }}])" class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-3 px-5 py-3.5 md:grid-cols-[minmax(0,1fr)_12rem_9rem_10rem]">
                            {{-- Business --}}
                            <a href="{{ route('businesses.overview', $client) }}" class="group flex min-w-0 items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600">
                                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-gray-100 dark:bg-white/10 text-sm font-semibold text-gray-600 dark:text-gray-300 ring-1 ring-gray-200 dark:ring-white/10 group-hover:bg-white dark:group-hover:bg-gray-900">
                                    {{ \Illuminate\Support\Str::of($client->name)->substr(0, 1)->upper() }}
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold text-gray-950 dark:text-white group-hover:text-brand-700 dark:group-hover:text-brand-400">{{ $client->name }}</span>
                                    <span class="block truncate text-sm text-gray-500 dark:text-gray-400">{{ $owner ? __('Owner: :name', ['name' => $owner->name]) : __('No owner') }}</span>
                                </span>
                            </a>

                            {{-- Plan --}}
                            <div class="max-md:col-start-1 max-md:row-start-2 max-md:pl-12">
                                @if ($hasOwnPlan)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-50 dark:bg-white/5 px-2.5 py-1 text-xs font-semibold text-gray-700 dark:text-gray-200 ring-1 ring-gray-200 dark:ring-white/10" title="{{ __('The business pays for its own plan.') }}">
                                        <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                        {{ __('Own plan') }}
                                    </span>
                                @elseif ($client->isCoveredByPractice())
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 dark:bg-brand-500/10 px-2.5 py-1 text-xs font-semibold text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20" title="{{ __('Covered by your firm’s plan.') }}">
                                        <span class="size-1.5 rounded-full bg-brand-500"></span>
                                        {{ __('Your plan') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 dark:bg-amber-500/10 px-2.5 py-1 text-xs font-semibold text-amber-800 dark:text-amber-200 ring-1 ring-amber-600/20 dark:ring-amber-400/20" title="{{ __('Read-only until your firm or the business has a plan.') }}">
                                        <x-icon name="lock-closed" class="size-3!" stroke-width="2" />
                                        {{ __('Read-only') }}
                                    </span>
                                @endif
                            </div>

                            {{-- Client since --}}
                            <p class="hidden text-sm text-gray-500 dark:text-gray-400 md:block" @if ($client->practice_linked_at) title="{{ $client->practice_linked_at->setTimezone(config('app.display_timezone'))->translatedFormat('j F Y') }}" @endif>
                                {{ $client->practice_linked_at?->setTimezone(config('app.display_timezone'))->translatedFormat('j M Y') ?? '—' }}
                            </p>

                            {{-- Actions --}}
                            <div class="flex items-center justify-end gap-1 max-md:col-start-2 max-md:row-span-2 max-md:row-start-1">
                                <a href="{{ route('businesses.overview', $client) }}" class="{{ $subtleButton }}">
                                    {{ __('Open') }}
                                    <x-icon name="arrow-right" class="size-4" />
                                </a>

                                @if ($canManageClients)
                                    <div x-data="{ removing: false }" @keydown.escape.window="removing = false">
                                        <button type="button" @click="removing = true" class="{{ $subtleButton }} hover:text-red-600!">{{ __('Remove') }}</button>

                                        <x-dialog show="removing" :label="__('Stop managing :client', ['client' => $client->name])">
                                            <form
                                                x-data="apiForm({
                                                    url: @js(route('api.v1.businesses.clients.destroy', [$business, $client])),
                                                    method: 'DELETE',
                                                    fields: { password: '' },
                                                    flash: @js(__(':client is no longer a client.', ['client' => $client->name])),
                                                })"
                                                x-init="$watch('removing', (open) => open ? $nextTick(() => $refs.removePassword.focus()) : (form.password = '', errors = {}, message = ''))"
                                                @submit.prevent="submit"
                                                novalidate
                                            >
                                                <div class="flex flex-col gap-5 p-6">
                                                    <div class="flex items-start gap-4">
                                                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 ring-1 ring-red-100 dark:ring-red-400/20">
                                                            <x-icon name="briefcase" class="size-5" />
                                                        </span>
                                                        <div class="flex flex-col gap-1">
                                                            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Stop managing :client?', ['client' => $client->name]) }}</h2>
                                                            <p class="text-sm leading-relaxed text-gray-500 dark:text-gray-400">
                                                                {{ __('Your staff lose access straight away, and the business stops being covered by your plan. Its records stay as they are.') }}
                                                                @if ($owner?->is(auth()->user()))
                                                                    {{ __('You stay its owner.') }}
                                                                @endif
                                                            </p>
                                                        </div>
                                                    </div>

                                                    <x-form.input name="password" type="password" model="form.password" :label="__('Enter your password to confirm')" autocomplete="current-password" x-ref="removePassword" />
                                                    <p x-cloak x-show="message" x-text="message" class="-mt-3 text-sm text-red-600 dark:text-red-400" role="alert"></p>
                                                </div>

                                                <div class="flex flex-col-reverse gap-3 border-t border-gray-100 dark:border-white/10 bg-gray-50/70 dark:bg-white/[0.03] px-6 py-4 sm:flex-row sm:justify-end">
                                                    <button type="button" @click="removing = false" class="{{ $secondaryButton }}">{{ __('Keep client') }}</button>
                                                    <button type="submit" :disabled="submitting" class="{{ $dangerButton }}">
                                                        <span x-text="submitting ? @js(__('Removing…')) : @js(__('Stop managing'))">{{ __('Stop managing') }}</span>
                                                    </button>
                                                </div>
                                            </form>
                                        </x-dialog>
                                    </div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div x-cloak x-show="visibleClients === 0" class="flex flex-col items-center gap-1 px-5 py-12 text-center">
                    <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('No clients match your search') }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Try a different business or owner name.') }}</p>
                </div>
                @endif
                </div>

                {{-- Requests --}}
                <div x-cloak x-show="tab === 'requests'" role="tabpanel">
                    @if ($linkRequests->isEmpty())
                        <div class="flex flex-col items-center gap-3 px-5 py-14 text-center">
                            <span class="grid size-12 place-items-center rounded-full bg-gray-50 dark:bg-white/5 text-gray-400 dark:text-gray-500 ring-1 ring-gray-200 dark:ring-white/10">
                                <x-icon name="envelope" />
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('No requests') }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Ask the owner of a business already on Paycheck to make you their accounting firm.') }}</p>
                            </div>
                            @if ($canManageClients)
                                <button type="button" @click="addMode = 'existing'; adding = true" class="{{ $secondaryButton }} mt-1">
                                    <x-icon name="paper-airplane" class="size-4 text-gray-500 dark:text-gray-400" />
                                    {{ __('Send a request') }}
                                </button>
                            @endif
                        </div>
                    @else
                        <div class="hidden grid-cols-[minmax(0,1fr)_11rem_12rem] gap-4 border-b border-gray-100 dark:border-white/10 bg-gray-50/60 dark:bg-white/[0.03] px-5 py-2.5 text-xs font-medium text-gray-500 dark:text-gray-400 md:grid">
                            <span>{{ __('Sent to') }}</span>
                            <span>{{ __('Status') }}</span>
                            <span class="sr-only">{{ __('Actions') }}</span>
                        </div>

                        <ul class="divide-y divide-gray-100 dark:divide-white/5">
                            @foreach ($linkRequests as $linkRequest)
                                <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2 px-5 py-3.5 md:grid-cols-[minmax(0,1fr)_11rem_12rem]">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-gray-50 dark:bg-white/5 text-gray-400 dark:text-gray-500 ring-1 ring-gray-200 dark:ring-white/10">
                                            <x-icon name="envelope" class="size-[1.1rem]" />
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $linkRequest->email }}</p>
                                            <p class="truncate text-sm text-gray-500 dark:text-gray-400">
                                                {{ $linkRequest->requester
                                                    ? __('Sent by :name on :date', ['name' => $linkRequest->requester->name, 'date' => $linkRequest->updated_at?->setTimezone(config('app.display_timezone'))->translatedFormat('j M Y')])
                                                    : __('Sent on :date', ['date' => $linkRequest->updated_at?->setTimezone(config('app.display_timezone'))->translatedFormat('j M Y')]) }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="max-md:col-start-1 max-md:pl-12">
                                        @switch($linkRequest->displayStatus())
                                            @case('declined')
                                                <span class="inline-flex items-center rounded-full bg-red-50 dark:bg-red-500/10 px-2.5 py-1 text-xs font-semibold text-red-700 dark:text-red-300 ring-1 ring-red-600/15 dark:ring-red-400/20">{{ __('Declined') }}</span>
                                                @break
                                            @case('expired')
                                                <span class="inline-flex items-center rounded-full bg-amber-50 dark:bg-amber-500/10 px-2.5 py-1 text-xs font-semibold text-amber-700 dark:text-amber-400 ring-1 ring-amber-200 dark:ring-amber-400/20">{{ __('Expired') }}</span>
                                                @break
                                            @default
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-50 dark:bg-white/5 px-2.5 py-1 text-xs font-semibold text-gray-600 dark:text-gray-300 ring-1 ring-gray-200 dark:ring-white/10" title="{{ __('Expires :date', ['date' => $linkRequest->expires_at->setTimezone(config('app.display_timezone'))->translatedFormat('j F Y')]) }}">
                                                    <x-icon name="clock" class="size-3.5 text-gray-400 dark:text-gray-500" />
                                                    {{ __('Waiting · :time left', ['time' => $linkRequest->expires_at->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE, short: true)]) }}
                                                </span>
                                        @endswitch
                                    </div>

                                    <div class="flex items-center justify-end gap-1 max-md:col-start-2 max-md:row-span-2 max-md:row-start-1">
                                        @if ($canManageClients)
                                            <div x-data="apiAction({ url: @js(route('api.v1.businesses.link-requests.resend', [$business, $linkRequest])), redirect: @js(route('businesses.clients', [$business, 'tab' => 'requests'])), flash: @js(__('Request sent again to :email.', ['email' => $linkRequest->email])) })" class="flex flex-col items-end">
                                                <button type="button" @click="run()" :disabled="busy" class="{{ $subtleButton }}">
                                                    <x-icon name="arrow-path" class="size-4" x-bind:class="busy && 'animate-spin'" />
                                                    {{ __('Resend') }}
                                                </button>
                                                <p x-cloak x-show="error" x-text="error" class="text-right text-sm text-red-600 dark:text-red-400" role="alert"></p>
                                            </div>

                                            <div x-data="apiAction({ url: @js(route('api.v1.businesses.link-requests.destroy', [$business, $linkRequest])), method: 'DELETE', confirm: true, redirect: @js(route('businesses.clients', [$business, 'tab' => 'requests'])), flash: @js(__('Request to :email cancelled.', ['email' => $linkRequest->email])) })" class="flex flex-col items-end">
                                                <div class="flex items-center gap-1.5">
                                                    <button type="button" x-show="! confirming" @click="run()" class="{{ $subtleButton }} hover:text-red-600!">{{ $linkRequest->isOpen() ? __('Cancel') : __('Remove') }}</button>
                                                    <template x-if="confirming">
                                                        <span class="flex items-center gap-1.5">
                                                            <button type="button" @click="cancel()" class="{{ $subtleButton }}">{{ __('Keep') }}</button>
                                                            <button type="button" @click="run()" :disabled="busy" class="{{ $dangerButton }} h-9! px-3!">{{ $linkRequest->isOpen() ? __('Cancel it') : __('Remove it') }}</button>
                                                        </span>
                                                    </template>
                                                </div>
                                                <p x-cloak x-show="error" x-text="error" class="text-right text-sm text-red-600 dark:text-red-400" role="alert"></p>
                                            </div>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>

            <div class="flex items-start gap-3 rounded-2xl bg-gray-50 dark:bg-white/5 px-5 py-4 ring-1 ring-gray-200/70 dark:ring-white/10">
                <x-icon name="information-circle" class="mt-px size-5 text-gray-400 dark:text-gray-500" />
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    {{ __('Clients on your plan can add new work while your firm’s plan is active. A client’s owner can remove your firm at any time from their Team page.') }}
                </p>
            </div>
        @endif

        {{-- Add client dialog --}}
        @if ($canManageClients)
            <x-dialog show="adding" :label="__('Add a client')" class="max-w-lg!">
                <div class="flex items-start justify-between gap-4 px-6 pt-6">
                    <div class="flex items-start gap-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20">
                            <x-icon name="briefcase" class="size-5" />
                        </span>
                        <div>
                            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Add a client') }}</h2>
                            <p class="text-sm text-gray-500 dark:text-gray-400" x-text="addMode === 'new'
                                ? @js(__('For a business that isn’t on Paycheck yet. You’ll be its owner for now, and your plan covers it.'))
                                : @js(__('For a business already on Paycheck. We’ll email the owner, and it becomes your client when they accept.'))"></p>
                        </div>
                    </div>
                    <button type="button" @click="adding = false" class="-mt-1 -mr-2 grid size-8 shrink-0 place-items-center rounded-lg text-gray-400 dark:text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-icon name="x-mark" class="size-4" />
                        <span class="sr-only">{{ __('Close') }}</span>
                    </button>
                </div>

                <div class="px-6 pt-5">
                    <div role="radiogroup" aria-label="{{ __('Is the business on Paycheck?') }}" class="grid grid-cols-2 gap-1 rounded-lg bg-gray-100 dark:bg-white/10 p-1">
                        @foreach (['new' => __('New to Paycheck'), 'existing' => __('Already on Paycheck')] as $mode => $label)
                            <button
                                type="button"
                                role="radio"
                                :aria-checked="addMode === @js($mode)"
                                @click="addMode = @js($mode)"
                                :class="addMode === @js($mode) ? 'bg-white dark:bg-gray-900 text-gray-950 dark:text-white shadow-xs ring-1 ring-gray-200 dark:ring-white/10' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-white'"
                                class="rounded-md px-3 py-1.5 text-sm font-semibold transition"
                            >{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                <form
                    x-show="addMode === 'new'"
                    x-data="apiForm({
                        url: @js(route('api.v1.businesses.clients.store', $business)),
                        fields: { name: '', is_professional_services: false, financial_year_start_month: 1, rc_number: '', tin: '' },
                        redirect: @js(route('businesses.overview', ['business' => '__ID__'])),
                        flash: @js(__(':name was added as a client.')),
                    })"
                    x-init="$watch('adding', (open) => open && addMode === 'new' && $nextTick(() => $refs.clientName.focus())); adding && addMode === 'new' && $nextTick(() => $refs.clientName.focus())"
                    @submit.prevent="submit"
                    novalidate
                >
                    <div class="flex flex-col gap-5 px-6 py-6">
                        <x-form.input name="name" model="form.name" :label="__('Business name')" placeholder="Adeyemi Foods Ltd" autocomplete="off" x-ref="clientName" />

                        <div class="flex flex-col gap-2">
                            <span id="client-professional-services-label" class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ __('Does it mainly sell professional services?') }}</span>
                            <div role="radiogroup" aria-labelledby="client-professional-services-label" class="inline-flex w-fit rounded-lg bg-gray-100 dark:bg-white/10 p-1">
                                @foreach ([false => __('No'), true => __('Yes')] as $value => $label)
                                    <button
                                        type="button"
                                        role="radio"
                                        :aria-checked="form.is_professional_services === @js((bool) $value)"
                                        @click="form.is_professional_services = @js((bool) $value)"
                                        :class="form.is_professional_services === @js((bool) $value) ? 'bg-white dark:bg-gray-900 text-gray-950 dark:text-white shadow-xs ring-1 ring-gray-200 dark:ring-white/10' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-white'"
                                        class="min-w-20 rounded-md px-4 py-1.5 text-sm font-semibold transition"
                                    >{{ $label }}</button>
                                @endforeach
                            </div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Professional services firms can’t claim the ₦100m small-company exemption.') }}</p>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="client_financial_year_start_month" class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ __('Financial year starts in') }}</label>
                            <div class="relative w-full max-w-xs">
                                <select
                                    id="client_financial_year_start_month"
                                    x-model.number="form.financial_year_start_month"
                                    class="block h-11 w-full appearance-none rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 pr-10 pl-3.5 text-base text-gray-950 dark:text-white shadow-xs transition hover:border-gray-400 dark:hover:border-white/25 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 dark:focus:ring-brand-400/20 focus:outline-none"
                                >
                                    @foreach ($months as $number => $monthName)
                                        <option value="{{ $number }}">{{ $monthName }}</option>
                                    @endforeach
                                </select>
                                <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-gray-500 dark:text-gray-400" />
                            </div>
                            <p x-cloak x-show="hasError('financial_year_start_month')" x-text="errors.financial_year_start_month" class="text-sm text-red-600 dark:text-red-400"></p>
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-form.input name="rc_number" model="form.rc_number" :label="__('CAC RC number')" placeholder="RC 1234567" optional />
                            <x-form.input name="tin" model="form.tin" :label="__('Tax ID (TIN)')" placeholder="12345678-0001" inputmode="numeric" optional />
                        </div>

                        <p x-cloak x-show="message" x-text="message" role="alert" class="text-sm text-red-600 dark:text-red-400"></p>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-gray-100 dark:border-white/10 bg-gray-50/70 dark:bg-white/[0.03] px-6 py-4 sm:flex-row sm:justify-end">
                        <button type="button" @click="adding = false" class="{{ $secondaryButton }}">{{ __('Cancel') }}</button>
                        <button type="submit" :disabled="submitting" class="{{ $primaryButton }}">
                            <span x-text="submitting ? @js(__('Adding…')) : @js(__('Add client'))">{{ __('Add client') }}</span>
                        </button>
                    </div>
                </form>

                <form
                    x-cloak
                    x-show="addMode === 'existing'"
                    x-data="apiForm({
                        url: @js(route('api.v1.businesses.link-requests.store', $business)),
                        fields: { email: '' },
                        redirect: @js(route('businesses.clients', [$business, 'tab' => 'requests'])),
                        flash: @js(__('Request sent to :email.')),
                    })"
                    x-init="$watch('addMode', (mode) => mode === 'existing' && $nextTick(() => $refs.ownerEmail.focus()))"
                    @submit.prevent="submit"
                    novalidate
                >
                    <div class="flex flex-col gap-5 px-6 py-6">
                        <x-form.input name="email" type="email" model="form.email" :label="__('Business owner’s email')" placeholder="owner@business.ng" autocomplete="off" x-ref="ownerEmail" />

                        <ul class="flex flex-col gap-2 rounded-xl bg-gray-50 dark:bg-white/5 p-4 text-sm text-gray-600 dark:text-gray-300 ring-1 ring-gray-200/70 dark:ring-white/10">
                            <li class="flex items-start gap-2">
                                <x-icon name="envelope" class="mt-px size-4 text-gray-400 dark:text-gray-500" />
                                {{ __('We’ll email them a link to review your request. It lasts :days days.', ['days' => config('businesses.link_requests.expire_after_days')]) }}
                            </li>
                            <li class="flex items-start gap-2">
                                <x-icon name="building-office" class="mt-px size-4 text-gray-400 dark:text-gray-500" />
                                {{ __('If they own more than one business, they choose which one you’ll look after.') }}
                            </li>
                            <li class="flex items-start gap-2">
                                <x-icon name="lock-closed" class="mt-px size-4 text-gray-400 dark:text-gray-500" />
                                {{ __('Nothing is shared until they accept, and you’ll see their answer under Requests.') }}
                            </li>
                        </ul>

                        <p x-cloak x-show="message" x-text="message" role="alert" class="text-sm text-red-600 dark:text-red-400"></p>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-gray-100 dark:border-white/10 bg-gray-50/70 dark:bg-white/[0.03] px-6 py-4 sm:flex-row sm:justify-end">
                        <button type="button" @click="adding = false" class="{{ $secondaryButton }}">{{ __('Cancel') }}</button>
                        <button type="submit" :disabled="submitting" class="{{ $primaryButton }}">
                            <x-icon name="paper-airplane" class="size-4" />
                            <span x-text="submitting ? @js(__('Sending…')) : @js(__('Send request'))">{{ __('Send request') }}</span>
                        </button>
                    </div>
                </form>
            </x-dialog>
        @endif
    </div>
</x-layouts.app>
