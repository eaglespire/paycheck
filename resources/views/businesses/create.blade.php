@use('App\Enums\BusinessType')

@php
    $isFirmSetup = $chosenType === BusinessType::Practice;
    $months = collect(range(1, 12))->mapWithKeys(fn (int $month) => [$month => now()->setDate(2000, $month, 1)->translatedFormat('F')]);
    $shortMonths = collect(range(1, 12))->mapWithKeys(fn (int $month) => [$month => now()->setDate(2000, $month, 1)->translatedFormat('M')]);
@endphp

<x-layouts.app :title="$isFirmSetup ? __('Set up your accounting firm') : __('Add your business')">
    <x-slot:description>
        {{ __('This takes about a minute. You can change these details later.') }}
        @if ($chosenType)
            <span class="whitespace-nowrap">{{ __('Not right?') }} <a href="{{ route('dashboard') }}" class="font-semibold text-brand-700 dark:text-brand-400 hover:text-brand-800 dark:hover:text-brand-300">{{ __('Change') }}</a></span>
        @endif
    </x-slot:description>

    <form
        x-data="{ ...apiForm({
            url: @js(route('api.v1.businesses.store')),
            fields: {
                name: '',
                type: @js($selectedType->value),
                is_professional_services: @js($selectedType === BusinessType::Practice),
                financial_year_start_month: 1,
                rc_number: '',
                tin: '',
            },
            redirect: @js($returnToLinkRequest ?? url('/b/__ID__')),
        }), get isFirm() { return this.form.type === @js(BusinessType::Practice->value) }, typeLabels: @js(collect($businessTypes)->mapWithKeys(fn ($type) => [$type->value => $type->label()])), shortMonths: @js($shortMonths) }"
        @submit.prevent="submit"
        class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_21rem]"
        novalidate
    >
        <div class="overflow-hidden rounded-2xl bg-white dark:bg-gray-900 shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
            <div class="divide-y divide-gray-100 dark:divide-white/5">
                {{-- Name and type --}}
                <div class="grid gap-6 p-6 sm:p-8 md:grid-cols-3">
                    <div class="flex flex-col gap-1">
                        <h2 class="text-sm font-semibold text-gray-950 dark:text-white" x-text="isFirm ? @js(__('About the firm')) : @js(__('About the business'))">{{ $isFirmSetup ? __('About the firm') : __('About the business') }}</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400" x-text="isFirm ? @js(__('The name your clients know you by.')) : @js(__('The name your customers know you by.'))">{{ $isFirmSetup ? __('The name your clients know you by.') : __('The name your customers know you by.') }}</p>
                    </div>

                    <div class="flex flex-col gap-6 md:col-span-2">
                        <x-form.input name="name" model="form.name" :label="$isFirmSetup ? __('Firm name') : __('Business name')" :placeholder="$isFirmSetup ? 'Adebayo & Co Chartered Accountants' : 'Bakare Logistics Ltd'" autocomplete="organization" autofocus />

                        {{-- The type was already chosen on the dashboard; only ask when it wasn't. --}}
                        @if (! $chosenType)
                        <div class="flex flex-col gap-2">
                            <span id="type-label" class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ __('What kind of account is this?') }}</span>

                            <div role="radiogroup" aria-labelledby="type-label" class="grid gap-3 sm:grid-cols-2">
                                @foreach ($businessTypes as $businessType)
                                    <button
                                        type="button"
                                        role="radio"
                                        :aria-checked="form.type === @js($businessType->value)"
                                        @click="form.type = @js($businessType->value); form.is_professional_services = @js($businessType === BusinessType::Practice)"
                                        :class="form.type === @js($businessType->value)
                                            ? 'ring-2 ring-brand-600 bg-brand-50/50 dark:bg-brand-500/10'
                                            : 'ring-1 ring-gray-200 dark:ring-white/10 hover:ring-gray-300 dark:hover:ring-white/25'"
                                        class="relative flex flex-col gap-3 rounded-xl p-4 text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                    >
                                        <span class="flex items-center justify-between">
                                            <span
                                                :class="form.type === @js($businessType->value) ? 'bg-brand-700 dark:bg-brand-600 text-white' : 'bg-gray-100 dark:bg-white/10 text-gray-500 dark:text-gray-400'"
                                                class="grid size-9 place-items-center rounded-lg transition"
                                            >
                                                <x-icon :name="$businessType->icon()" class="size-[1.1rem]" />
                                            </span>
                                            <span
                                                :class="form.type === @js($businessType->value) ? 'border-brand-700 bg-brand-700 dark:bg-brand-600' : 'border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900'"
                                                class="grid size-5 place-items-center rounded-full border transition"
                                            >
                                                <span x-show="form.type === @js($businessType->value)" class="size-2 rounded-full bg-white dark:bg-gray-900"></span>
                                            </span>
                                        </span>
                                        <span class="flex flex-col gap-0.5">
                                            <span class="text-sm font-semibold text-gray-950 dark:text-white">{{ $businessType->label() }}</span>
                                            <span class="text-sm leading-relaxed text-gray-500 dark:text-gray-400">{{ $businessType->description() }}</span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>

                            <p x-cloak x-show="hasError('type')" x-text="errors.type" class="text-sm text-red-600 dark:text-red-400"></p>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Tax profile --}}
                <div class="grid gap-6 p-6 sm:p-8 md:grid-cols-3">
                    <div class="flex flex-col gap-1">
                        <h2 class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('Tax profile') }}</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Used to track your turnover against the small-company threshold.') }}</p>
                    </div>

                    <div class="flex flex-col gap-6 md:col-span-2">
                        {{-- An accounting firm always sells professional services, so it isn't asked. --}}
                        <div x-show="! isFirm" @if ($isFirmSetup) x-cloak @endif class="flex flex-col gap-2">
                            <span id="professional-services-label" class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ __('Do you mainly sell professional services?') }}</span>

                            <div role="radiogroup" aria-labelledby="professional-services-label" class="inline-flex w-fit rounded-lg bg-gray-100 dark:bg-white/10 p-1">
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

                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                {{ __('For example legal, accounting, consulting or medical services. Professional services firms cannot claim the ₦100m small-company tax exemption.') }}
                            </p>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="financial_year_start_month" class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ __('Financial year starts in') }}</label>
                            <div class="relative w-full max-w-xs">
                                <select
                                    id="financial_year_start_month"
                                    name="financial_year_start_month"
                                    x-model.number="form.financial_year_start_month"
                                    class="block h-11 w-full appearance-none rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 pr-10 pl-3.5 text-base text-gray-950 dark:text-white shadow-xs transition hover:border-gray-400 dark:hover:border-white/25 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 dark:focus:ring-brand-400/20 focus:outline-none"
                                >
                                    @foreach ($months as $number => $monthName)
                                        <option value="{{ $number }}">{{ $monthName }}</option>
                                    @endforeach
                                </select>
                                <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-gray-500 dark:text-gray-400" />
                            </div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Most Nigerian businesses use January.') }}</p>
                            <p x-cloak x-show="hasError('financial_year_start_month')" x-text="errors.financial_year_start_month" class="text-sm text-red-600 dark:text-red-400"></p>
                        </div>
                    </div>
                </div>

                {{-- Registration --}}
                <div class="grid gap-6 p-6 sm:p-8 md:grid-cols-3">
                    <div class="flex flex-col gap-1">
                        <h2 class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('Registration') }}</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Skip this for now if you don’t have them to hand. You’ll need them before NRS e-invoicing.') }}</p>
                    </div>

                    <div class="grid gap-6 sm:grid-cols-2 md:col-span-2">
                        <x-form.input name="rc_number" model="form.rc_number" :label="__('CAC RC number')" placeholder="RC 1234567" optional />
                        <x-form.input name="tin" model="form.tin" :label="__('Tax ID (TIN)')" placeholder="12345678-0001" inputmode="numeric" optional />
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-gray-100 dark:border-white/10 bg-gray-50/70 dark:bg-white/[0.03] px-6 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                <p x-cloak x-show="message" x-text="message" role="alert" class="text-sm text-red-600 dark:text-red-400"></p>

                <div class="flex items-center gap-3 sm:ml-auto">
                    <a href="{{ route('dashboard') }}" class="inline-flex h-11 items-center rounded-lg px-4 text-sm font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/10 hover:text-gray-900 dark:hover:text-white">
                        {{ __('Cancel') }}
                    </a>

                    <x-form.button class="w-auto! min-w-40" x-bind:disabled="submitting">
                        <svg x-cloak x-show="submitting" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                        </svg>
                        <span x-text="submitting ? @js(__('Creating…')) : (isFirm ? @js(__('Create firm')) : @js(__('Create business')))">{{ $isFirmSetup ? __('Create firm') : __('Create business') }}</span>
                    </x-form.button>
                </div>
            </div>
        </div>

        {{-- Live preview of what is being created --}}
        <aside class="hidden flex-col gap-4 xl:sticky xl:top-6 xl:flex" aria-label="{{ __('Preview') }}">
            <section class="relative isolate overflow-hidden rounded-2xl bg-brand-950 p-5 text-white shadow-sm">
                <div class="pointer-events-none absolute -top-20 -right-20 -z-10 size-56 rounded-full bg-brand-500/25 blur-3xl" aria-hidden="true"></div>

                <p class="text-xs font-semibold tracking-wider text-brand-200/70 uppercase">{{ __('Preview') }}</p>

                <div class="mt-4 flex items-center gap-3 rounded-xl bg-white/10 p-2.5 ring-1 ring-white/15">
                    <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-white dark:bg-gray-900 text-base font-semibold text-brand-950" x-text="(form.name.trim()[0] || '?').toUpperCase()">?</span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-semibold" x-text="form.name.trim() || (isFirm ? @js(__('Your firm name')) : @js(__('Your business name')))">{{ $isFirmSetup ? __('Your firm name') : __('Your business name') }}</span>
                        <span class="block truncate text-xs text-brand-100/70" x-text="typeLabels[form.type]"></span>
                    </span>
                </div>

                <dl class="mt-5 flex flex-col gap-3 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-brand-100/70">{{ __('Financial year') }}</dt>
                        <dd class="font-medium" x-text="shortMonths[form.financial_year_start_month] + ' – ' + shortMonths[(form.financial_year_start_month + 10) % 12 + 1]"></dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-brand-100/70">{{ __('₦100m exemption') }}</dt>
                        <dd>
                            <span x-show="! form.is_professional_services" class="inline-flex items-center gap-1 rounded-full bg-brand-300/15 px-2 py-0.5 text-xs font-semibold text-brand-200 ring-1 ring-brand-300/25">
                                <x-icon name="check" class="size-3" stroke-width="2.5" />{{ __('Can qualify') }}
                            </span>
                            <span x-cloak x-show="form.is_professional_services" class="inline-flex items-center rounded-full bg-amber-300/15 px-2 py-0.5 text-xs font-semibold text-amber-200 ring-1 ring-amber-300/25">{{ __('Not available') }}</span>
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-2xl bg-white dark:bg-gray-900 p-5 shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('NRS e-invoicing readiness') }}</h2>
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 tabular-nums" x-text="[form.rc_number, form.tin].filter((value) => value.trim()).length + '/2'"></span>
                </div>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('Optional today. You’ll need both before sending e-invoices.') }}</p>

                <ul class="mt-4 flex flex-col gap-2.5">
                    @foreach (['rc_number' => __('CAC RC number'), 'tin' => __('Tax ID (TIN)')] as $field => $label)
                        <li class="flex items-center gap-2.5 text-sm">
                            <span
                                :class="form.{{ $field }}.trim() ? 'bg-brand-600 text-white ring-brand-600' : 'bg-white dark:bg-gray-900 text-transparent ring-gray-300 dark:ring-white/15'"
                                class="grid size-5 shrink-0 place-items-center rounded-full ring-1 transition"
                            >
                                <x-icon name="check" class="size-3" stroke-width="2.5" />
                            </span>
                            <span :class="form.{{ $field }}.trim() ? 'text-gray-950 dark:text-white' : 'text-gray-500 dark:text-gray-400'">{{ $label }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </aside>
    </form>
</x-layouts.app>
