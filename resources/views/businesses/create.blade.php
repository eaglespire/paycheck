@php
    $months = collect(range(1, 12))->mapWithKeys(fn (int $month) => [$month => now()->setDate(2000, $month, 1)->translatedFormat('F')]);
@endphp

<x-layouts.app :title="__('Add your business')" :description="__('This takes about a minute. You can change these details later.')">
    <form
        x-data="apiForm({
            url: @js(route('api.v1.businesses.store')),
            fields: {
                name: '',
                type: @js($selectedType->value),
                is_professional_services: @js($selectedType === \App\Enums\BusinessType::Practice),
                financial_year_start_month: 1,
                rc_number: '',
                tin: '',
            },
            redirect: @js(url('/b/__ID__')),
        })"
        @submit.prevent="submit"
        class="max-w-3xl overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-200"
        novalidate
    >
        <div class="divide-y divide-gray-100">
            {{-- Name and type --}}
            <div class="grid gap-6 p-6 sm:p-8 md:grid-cols-3">
                <div class="flex flex-col gap-1">
                    <h2 class="text-sm font-semibold text-gray-950">{{ __('About the business') }}</h2>
                    <p class="text-sm text-gray-500">{{ __('The name your customers know you by.') }}</p>
                </div>

                <div class="flex flex-col gap-6 md:col-span-2">
                    <x-form.input name="name" model="form.name" :label="__('Business name')" placeholder="Bakare Logistics Ltd" autocomplete="organization" autofocus />

                    <div class="flex flex-col gap-2">
                        <span id="type-label" class="text-sm font-medium text-gray-800">{{ __('What kind of account is this?') }}</span>

                        <div role="radiogroup" aria-labelledby="type-label" class="grid gap-3 sm:grid-cols-2">
                            @foreach ($businessTypes as $businessType)
                                <button
                                    type="button"
                                    role="radio"
                                    :aria-checked="form.type === @js($businessType->value)"
                                    @click="form.type = @js($businessType->value)"
                                    :class="form.type === @js($businessType->value)
                                        ? 'ring-2 ring-brand-600 bg-brand-50/50'
                                        : 'ring-1 ring-gray-200 hover:ring-gray-300'"
                                    class="relative flex flex-col gap-3 rounded-xl p-4 text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                >
                                    <span class="flex items-center justify-between">
                                        <span
                                            :class="form.type === @js($businessType->value) ? 'bg-brand-700 text-white' : 'bg-gray-100 text-gray-500'"
                                            class="grid size-9 place-items-center rounded-lg transition"
                                        >
                                            <x-icon :name="$businessType->icon()" class="size-[1.1rem]" />
                                        </span>
                                        <span
                                            :class="form.type === @js($businessType->value) ? 'border-brand-700 bg-brand-700' : 'border-gray-300 bg-white'"
                                            class="grid size-5 place-items-center rounded-full border transition"
                                        >
                                            <span x-show="form.type === @js($businessType->value)" class="size-2 rounded-full bg-white"></span>
                                        </span>
                                    </span>
                                    <span class="flex flex-col gap-0.5">
                                        <span class="text-sm font-semibold text-gray-950">{{ $businessType->label() }}</span>
                                        <span class="text-sm leading-relaxed text-gray-500">{{ $businessType->description() }}</span>
                                    </span>
                                </button>
                            @endforeach
                        </div>

                        <p x-cloak x-show="hasError('type')" x-text="errors.type" class="text-sm text-red-600"></p>
                    </div>
                </div>
            </div>

            {{-- Tax profile --}}
            <div class="grid gap-6 p-6 sm:p-8 md:grid-cols-3">
                <div class="flex flex-col gap-1">
                    <h2 class="text-sm font-semibold text-gray-950">{{ __('Tax profile') }}</h2>
                    <p class="text-sm text-gray-500">{{ __('Used to track your turnover against the small-company threshold.') }}</p>
                </div>

                <div class="flex flex-col gap-6 md:col-span-2">
                    <div class="flex flex-col gap-2">
                        <span id="professional-services-label" class="text-sm font-medium text-gray-800">{{ __('Do you mainly sell professional services?') }}</span>

                        <div role="radiogroup" aria-labelledby="professional-services-label" class="inline-flex w-fit rounded-lg bg-gray-100 p-1">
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

                        <p class="text-sm text-gray-500">
                            {{ __('For example legal, accounting, consulting or medical services. Professional services firms cannot claim the ₦100m small-company tax exemption.') }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="financial_year_start_month" class="text-sm font-medium text-gray-800">{{ __('Financial year starts in') }}</label>
                        <select
                            id="financial_year_start_month"
                            x-model.number="form.financial_year_start_month"
                            class="block h-11 w-full max-w-xs rounded-lg border border-gray-300 bg-white px-3.5 text-base text-gray-950 shadow-xs transition hover:border-gray-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none"
                        >
                            @foreach ($months as $number => $monthName)
                                <option value="{{ $number }}">{{ $monthName }}</option>
                            @endforeach
                        </select>
                        <p class="text-sm text-gray-500">{{ __('Most Nigerian businesses use January.') }}</p>
                        <p x-cloak x-show="hasError('financial_year_start_month')" x-text="errors.financial_year_start_month" class="text-sm text-red-600"></p>
                    </div>
                </div>
            </div>

            {{-- Registration --}}
            <div class="grid gap-6 p-6 sm:p-8 md:grid-cols-3">
                <div class="flex flex-col gap-1">
                    <h2 class="text-sm font-semibold text-gray-950">{{ __('Registration') }}</h2>
                    <p class="text-sm text-gray-500">{{ __('Skip this for now if you don’t have them to hand. You’ll need them before NRS e-invoicing.') }}</p>
                </div>

                <div class="grid gap-6 sm:grid-cols-2 md:col-span-2">
                    <x-form.input name="rc_number" model="form.rc_number" :label="__('CAC RC number')" placeholder="RC 1234567" optional />
                    <x-form.input name="tin" model="form.tin" :label="__('Tax ID (TIN)')" placeholder="12345678-0001" inputmode="numeric" optional />
                </div>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-gray-100 bg-gray-50/70 px-6 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <p x-cloak x-show="message" x-text="message" role="alert" class="text-sm text-red-600"></p>

            <div class="flex items-center gap-3 sm:ml-auto">
                <a href="{{ route('dashboard') }}" class="inline-flex h-11 items-center rounded-lg px-4 text-sm font-semibold text-gray-600 hover:bg-gray-100 hover:text-gray-900">
                    {{ __('Cancel') }}
                </a>

                <x-form.button class="w-auto! min-w-40" x-bind:disabled="submitting">
                    <svg x-cloak x-show="submitting" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                    </svg>
                    <span x-text="submitting ? @js(__('Creating…')) : @js(__('Create business'))">{{ __('Create business') }}</span>
                </x-form.button>
            </div>
        </div>
    </form>
</x-layouts.app>
