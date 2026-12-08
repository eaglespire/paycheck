@php
    $months = collect(range(1, 12))->mapWithKeys(fn (int $month) => [$month => now()->setDate(2000, $month, 1)->translatedFormat('F')]);
    $searchIndex = $clients->map(fn ($client) => mb_strtolower($client->name.' '.$client->owner()?->name.' '.$client->owner()?->email))->values();
    $practiceHasPlan = $business->subscription?->hasAccess() ?? false;
    $paidByPractice = $clients->filter(fn ($client) => ! ($client->subscription?->hasAccess() ?? false) && $client->isCoveredByPractice())->count();
    $withoutPlan = $clients->reject->hasActiveSubscription()->count();

    $subtleButton = 'inline-flex h-9 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-100 hover:text-gray-950 disabled:opacity-60';
    $secondaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-white px-4 text-sm font-semibold text-gray-700 shadow-xs ring-1 ring-gray-300 transition hover:bg-gray-50';
    $primaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white shadow-[inset_0_1px_0_0_rgb(255_255_255/0.14),0_1px_2px_0_rgb(0_0_0/0.1)] ring-1 ring-brand-800 transition hover:bg-brand-800 disabled:opacity-60';
    $dangerButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-red-600 px-4 text-sm font-semibold text-white shadow-xs transition hover:bg-red-700 disabled:opacity-60';
@endphp

<x-layouts.app :title="__('Clients')" :business="$business" :eyebrow="$business->name">
    <x-slot:description>
        {{ __('The businesses whose books :practice keeps. Everyone in your firm can work in each one as its accountant.', ['practice' => $business->name]) }}
    </x-slot:description>

    @if ($canManageClients && $clients->isNotEmpty())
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
        @if ($clients->isEmpty())
            <section class="flex flex-col items-center gap-4 rounded-2xl bg-white px-6 py-16 text-center shadow-xs ring-1 ring-gray-200">
                <span class="grid size-14 place-items-center rounded-2xl bg-brand-50 text-brand-700 ring-1 ring-brand-600/15">
                    <x-icon name="briefcase" class="size-7" />
                </span>
                <div class="flex max-w-md flex-col gap-1">
                    <h2 class="text-base font-semibold text-gray-950">{{ __('No clients yet') }}</h2>
                    <p class="text-sm text-gray-500">
                        {{ $canManageClients
                            ? __('Add the businesses whose books you keep. You can start work on them straight away; the business owner doesn’t need an account.')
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
                    <p class="text-3xl font-semibold tracking-tight text-gray-950 tabular-nums">{{ $clients->count() }}</p>
                </x-stat-tile>

                <x-stat-tile :label="__('On your plan')" icon="credit-card">
                    <p class="text-3xl font-semibold tracking-tight text-gray-950 tabular-nums">{{ $paidByPractice }}</p>
                </x-stat-tile>

                <x-stat-tile :label="__('Read-only')" icon="lock-closed" class="col-span-2 sm:col-span-1">
                    <div class="flex items-end justify-between gap-3">
                        <p class="text-3xl font-semibold tracking-tight text-gray-950 tabular-nums">{{ $withoutPlan }}</p>
                        @if ($withoutPlan > 0 && ! $practiceHasPlan)
                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">{{ __('Your plan has ended') }}</span>
                        @endif
                    </div>
                </x-stat-tile>
            </div>

            {{-- Clients --}}
            <section class="overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-200">
                <div class="flex flex-col gap-3 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="flex items-center gap-2 text-base font-semibold text-gray-950">
                        {{ __('All clients') }}
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600 tabular-nums">{{ $clients->count() }}</span>
                    </h2>

                    <label class="relative block sm:w-64">
                        <span class="sr-only">{{ __('Search clients') }}</span>
                        <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                        <input type="search" x-model="search" placeholder="{{ __('Search by business or owner') }}"
                            class="block h-9 w-full rounded-lg border border-gray-300 bg-white pr-3 pl-9 text-sm text-gray-950 shadow-xs transition placeholder:text-gray-400 hover:border-gray-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                    </label>
                </div>

                <div class="hidden grid-cols-[minmax(0,1fr)_12rem_9rem_10rem] gap-4 border-b border-gray-100 bg-gray-50/60 px-5 py-2.5 text-xs font-medium text-gray-500 md:grid">
                    <span>{{ __('Business') }}</span>
                    <span>{{ __('Plan') }}</span>
                    <span>{{ __('Client since') }}</span>
                    <span class="sr-only">{{ __('Actions') }}</span>
                </div>

                <ul class="divide-y divide-gray-100">
                    @foreach ($clients as $index => $client)
                        @php
                            $owner = $client->owner();
                            $hasOwnPlan = $client->subscription?->hasAccess() ?? false;
                        @endphp

                        <li x-show="matches(searchIndex[{{ $index }}])" class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-3 px-5 py-3.5 md:grid-cols-[minmax(0,1fr)_12rem_9rem_10rem]">
                            {{-- Business --}}
                            <a href="{{ route('businesses.overview', $client) }}" class="group flex min-w-0 items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600">
                                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-gray-100 text-sm font-semibold text-gray-600 ring-1 ring-gray-200 group-hover:bg-white">
                                    {{ \Illuminate\Support\Str::of($client->name)->substr(0, 1)->upper() }}
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold text-gray-950 group-hover:text-brand-700">{{ $client->name }}</span>
                                    <span class="block truncate text-sm text-gray-500">{{ $owner ? __('Owner: :name', ['name' => $owner->name]) : __('No owner') }}</span>
                                </span>
                            </a>

                            {{-- Plan --}}
                            <div class="max-md:col-start-1 max-md:row-start-2 max-md:pl-12">
                                @if ($hasOwnPlan)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-50 px-2.5 py-1 text-xs font-semibold text-gray-700 ring-1 ring-gray-200" title="{{ __('The business pays for its own plan.') }}">
                                        <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                        {{ __('Own plan') }}
                                    </span>
                                @elseif ($client->isCoveredByPractice())
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 ring-1 ring-brand-600/15" title="{{ __('Covered by your firm’s plan.') }}">
                                        <span class="size-1.5 rounded-full bg-brand-500"></span>
                                        {{ __('Your plan') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-amber-600/20" title="{{ __('Read-only until your firm or the business has a plan.') }}">
                                        <x-icon name="lock-closed" class="size-3!" stroke-width="2" />
                                        {{ __('Read-only') }}
                                    </span>
                                @endif
                            </div>

                            {{-- Client since --}}
                            <p class="hidden text-sm text-gray-500 md:block" @if ($client->practice_linked_at) title="{{ $client->practice_linked_at->setTimezone(config('app.display_timezone'))->translatedFormat('j F Y') }}" @endif>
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
                                                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-red-50 text-red-600 ring-1 ring-red-100">
                                                            <x-icon name="briefcase" class="size-5" />
                                                        </span>
                                                        <div class="flex flex-col gap-1">
                                                            <h2 class="text-base font-semibold text-gray-950">{{ __('Stop managing :client?', ['client' => $client->name]) }}</h2>
                                                            <p class="text-sm leading-relaxed text-gray-500">
                                                                {{ __('Your staff lose access straight away, and the business stops being covered by your plan. Its records stay as they are.') }}
                                                                @if ($owner?->is(auth()->user()))
                                                                    {{ __('You stay its owner.') }}
                                                                @endif
                                                            </p>
                                                        </div>
                                                    </div>

                                                    <x-form.input name="password" type="password" model="form.password" :label="__('Enter your password to confirm')" autocomplete="current-password" x-ref="removePassword" />
                                                    <p x-cloak x-show="message" x-text="message" class="-mt-3 text-sm text-red-600" role="alert"></p>
                                                </div>

                                                <div class="flex flex-col-reverse gap-3 border-t border-gray-100 bg-gray-50/70 px-6 py-4 sm:flex-row sm:justify-end">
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
                    <p class="text-sm font-semibold text-gray-950">{{ __('No clients match your search') }}</p>
                    <p class="text-sm text-gray-500">{{ __('Try a different business or owner name.') }}</p>
                </div>
            </section>

            <div class="flex items-start gap-3 rounded-2xl bg-gray-50 px-5 py-4 ring-1 ring-gray-200/70">
                <x-icon name="information-circle" class="mt-px size-5 text-gray-400" />
                <p class="text-sm text-gray-600">
                    {{ __('Clients on your plan can add new work while your firm’s plan is active. A client’s owner can remove your firm at any time from their Team page.') }}
                </p>
            </div>
        @endif

        {{-- Add client dialog --}}
        @if ($canManageClients)
            <x-dialog show="adding" :label="__('Add a client')" class="max-w-lg!">
                <form
                    x-data="apiForm({
                        url: @js(route('api.v1.businesses.clients.store', $business)),
                        fields: { name: '', is_professional_services: false, financial_year_start_month: 1, rc_number: '', tin: '' },
                        redirect: @js(route('businesses.overview', ['business' => '__ID__'])),
                        flash: @js(__(':name was added as a client.')),
                    })"
                    x-init="$watch('adding', (open) => open && $nextTick(() => $refs.clientName.focus())); adding && $nextTick(() => $refs.clientName.focus())"
                    @submit.prevent="submit"
                    novalidate
                >
                    <div class="flex items-start justify-between gap-4 px-6 pt-6">
                        <div class="flex items-start gap-4">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-700 ring-1 ring-brand-600/15">
                                <x-icon name="briefcase" class="size-5" />
                            </span>
                            <div>
                                <h2 class="text-base font-semibold text-gray-950">{{ __('Add a client') }}</h2>
                                <p class="text-sm text-gray-500">{{ __('For a business that isn’t on Paycheck yet. You’ll be its owner for now, and your plan covers it.') }}</p>
                            </div>
                        </div>
                        <button type="button" @click="adding = false" class="-mt-1 -mr-2 grid size-8 shrink-0 place-items-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                            <x-icon name="x-mark" class="size-4" />
                            <span class="sr-only">{{ __('Close') }}</span>
                        </button>
                    </div>

                    <div class="flex flex-col gap-5 px-6 py-6">
                        <x-form.input name="name" model="form.name" :label="__('Business name')" placeholder="Adeyemi Foods Ltd" autocomplete="off" x-ref="clientName" />

                        <div class="flex flex-col gap-2">
                            <span id="client-professional-services-label" class="text-sm font-medium text-gray-800">{{ __('Does it mainly sell professional services?') }}</span>
                            <div role="radiogroup" aria-labelledby="client-professional-services-label" class="inline-flex w-fit rounded-lg bg-gray-100 p-1">
                                @foreach ([false => __('No'), true => __('Yes')] as $value => $label)
                                    <button
                                        type="button"
                                        role="radio"
                                        :aria-checked="form.is_professional_services === @js((bool) $value)"
                                        @click="form.is_professional_services = @js((bool) $value)"
                                        :class="form.is_professional_services === @js((bool) $value) ? 'bg-white text-gray-950 shadow-xs ring-1 ring-gray-200' : 'text-gray-500 hover:text-gray-800'"
                                        class="min-w-20 rounded-md px-4 py-1.5 text-sm font-semibold transition"
                                    >{{ $label }}</button>
                                @endforeach
                            </div>
                            <p class="text-sm text-gray-500">{{ __('Professional services firms can’t claim the ₦100m small-company exemption.') }}</p>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="client_financial_year_start_month" class="text-sm font-medium text-gray-800">{{ __('Financial year starts in') }}</label>
                            <div class="relative w-full max-w-xs">
                                <select
                                    id="client_financial_year_start_month"
                                    x-model.number="form.financial_year_start_month"
                                    class="block h-11 w-full appearance-none rounded-lg border border-gray-300 bg-white pr-10 pl-3.5 text-base text-gray-950 shadow-xs transition hover:border-gray-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none"
                                >
                                    @foreach ($months as $number => $monthName)
                                        <option value="{{ $number }}">{{ $monthName }}</option>
                                    @endforeach
                                </select>
                                <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-gray-500" />
                            </div>
                            <p x-cloak x-show="hasError('financial_year_start_month')" x-text="errors.financial_year_start_month" class="text-sm text-red-600"></p>
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-form.input name="rc_number" model="form.rc_number" :label="__('CAC RC number')" placeholder="RC 1234567" optional />
                            <x-form.input name="tin" model="form.tin" :label="__('Tax ID (TIN)')" placeholder="12345678-0001" inputmode="numeric" optional />
                        </div>

                        <p x-cloak x-show="message" x-text="message" role="alert" class="text-sm text-red-600"></p>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-gray-100 bg-gray-50/70 px-6 py-4 sm:flex-row sm:justify-end">
                        <button type="button" @click="adding = false" class="{{ $secondaryButton }}">{{ __('Cancel') }}</button>
                        <button type="submit" :disabled="submitting" class="{{ $primaryButton }}">
                            <span x-text="submitting ? @js(__('Adding…')) : @js(__('Add client'))">{{ __('Add client') }}</span>
                        </button>
                    </div>
                </form>
            </x-dialog>
        @endif
    </div>
</x-layouts.app>
