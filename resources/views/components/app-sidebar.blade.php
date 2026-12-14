@props(['business' => null])

{{-- Navigation shared by the desktop sidebar and the mobile menu. --}}

@php
    $user = auth()->user();
    $overviewUrl = $business ? route('businesses.overview', $business) : route('dashboard');
@endphp

<div {{ $attributes->merge(['class' => 'flex h-full flex-col']) }}>
    <div class="flex h-16 shrink-0 items-center px-5">
        <a href="{{ $overviewUrl }}" class="rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600"><x-logo /></a>
    </div>

    @if ($business)
        <div class="px-3">
            <x-business-switcher :current="$business" />
        </div>
    @endif

    <nav class="flex flex-1 flex-col gap-0.5 overflow-y-auto px-3 py-5" aria-label="{{ __('Main') }}">
        <x-nav.link icon="home" :href="$overviewUrl" :active="request()->routeIs('dashboard', 'businesses.overview')">{{ __('Overview') }}</x-nav.link>
        @if ($business)
            @can('viewClients', $business)
                <x-nav.link icon="briefcase" :href="route('businesses.clients', $business)" :active="request()->routeIs('businesses.clients')">{{ __('Clients') }}</x-nav.link>
            @endcan
            <x-nav.link icon="users" :href="route('businesses.team', $business)" :active="request()->routeIs('businesses.team')">{{ __('Team') }}</x-nav.link>
            <x-nav.link icon="building-library" :href="route('businesses.bank-accounts', $business)" :active="request()->routeIs('businesses.bank-accounts')">{{ __('Bank accounts') }}</x-nav.link>
            @can('manageCategories', $business)
                <x-nav.link icon="tag" :href="route('businesses.categories', $business)" :active="request()->routeIs('businesses.categories')">{{ __('Categories') }}</x-nav.link>
            @endcan
            @can('viewActivity', $business)
                <x-nav.link icon="clock" :href="route('businesses.activity', $business)" :active="request()->routeIs('businesses.activity')">{{ __('Activity') }}</x-nav.link>
            @endcan
            @can('manageBilling', $business)
                <x-nav.link icon="credit-card" :href="route('businesses.billing', $business)" :active="request()->routeIs('businesses.billing')">{{ __('Billing') }}</x-nav.link>
            @endcan
        @endif

        <p class="mt-6 mb-1.5 px-2.5 text-[0.7rem] font-semibold tracking-wider text-gray-400 uppercase dark:text-gray-500">{{ __('Modules') }}</p>
        <x-nav.link icon="shield-check" soon>{{ __('Payments') }}</x-nav.link>
        @if ($business && $user->can('manageStatements', $business))
            <x-nav.link icon="document-text" :href="route('businesses.statements', $business)" :active="request()->routeIs('businesses.statements*')">{{ __('Statements') }}</x-nav.link>
            <x-nav.link icon="banknotes" :href="route('businesses.money', $business)" :active="request()->routeIs('businesses.money')">{{ __('Money') }}</x-nav.link>
        @else
            <x-nav.link icon="document-text" soon>{{ __('Statements') }}</x-nav.link>
        @endif
        <x-nav.link icon="receipt" soon>{{ __('Invoices') }}</x-nav.link>
    </nav>

    @if ($business)
        <x-trial-meter :business="$business" class="mx-3" />
    @endif

    {{-- Account menu, opening upwards --}}
    <div x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false" class="relative p-3">
        <div
            x-cloak
            x-show="open"
            x-transition.origin.bottom
            class="absolute inset-x-3 bottom-full z-20 mb-1 rounded-xl bg-white p-1.5 shadow-lg ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10"
        >
            <div class="px-2.5 pt-1.5 pb-2">
                <p class="text-[0.7rem] font-semibold tracking-wider text-gray-400 uppercase dark:text-gray-500">{{ __('Signed in as') }}</p>
                <p class="truncate text-sm font-medium text-gray-950 dark:text-white">{{ $user->email }}</p>
            </div>
            <div x-data="themeSwitcher" class="border-t border-gray-100 px-2.5 py-2 dark:border-white/10">
                <p class="mb-1.5 text-[0.7rem] font-semibold tracking-wider text-gray-400 uppercase dark:text-gray-500">{{ __('Theme') }}</p>
                <div class="grid grid-cols-3 gap-1 rounded-lg bg-gray-100 p-0.5 dark:bg-white/5" role="radiogroup" aria-label="{{ __('Theme') }}">
                    @foreach (['light' => [__('Light'), 'sun'], 'dark' => [__('Dark'), 'moon'], 'system' => [__('System'), 'computer-desktop']] as $theme => [$label, $icon])
                        <button
                            type="button"
                            role="radio"
                            @click="choose(@js($theme))"
                            :aria-checked="theme === @js($theme)"
                            :class="theme === @js($theme) ? 'bg-white text-gray-950 shadow-xs dark:bg-white/15 dark:text-white' : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white'"
                            class="flex h-7 items-center justify-center gap-1 rounded-md text-xs font-medium transition"
                        >
                            <x-icon :name="$icon" class="size-3.5" />
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>
            <div class="border-t border-gray-100 pt-1 dark:border-white/10">
                <a href="{{ route('businesses.create') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/5">
                    <x-icon name="plus" class="size-4 text-gray-400" />
                    {{ __('Add a business') }}
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/5">
                        <x-icon name="logout" class="size-4 text-gray-400" />
                        {{ __('Log out') }}
                    </button>
                </form>
            </div>
        </div>

        <button
            type="button"
            @click="open = ! open"
            :aria-expanded="open"
            aria-haspopup="true"
            class="flex w-full items-center gap-3 rounded-xl p-2 text-left transition hover:bg-gray-200/50 dark:hover:bg-white/5"
        >
            <x-avatar :user="$user" class="size-8!" />
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $user->name }}</span>
                <span class="block truncate text-xs text-gray-500 dark:text-gray-400">{{ $user->email }}</span>
            </span>
            <x-icon name="chevron-up-down" class="size-4 text-gray-400" />
        </button>
    </div>
</div>
