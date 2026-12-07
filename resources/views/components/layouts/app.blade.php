@props(['title', 'description' => null, 'business' => null])

@php
    $user = auth()->user();
    $overviewUrl = $business ? route('businesses.overview', $business) : route('dashboard');
@endphp

<x-layouts.document :title="$title" class="bg-gray-50">
    <div class="min-h-full">
        {{-- Desktop sidebar --}}
        <aside class="fixed inset-y-0 left-0 hidden w-64 flex-col border-r border-gray-200 bg-white lg:flex">
            <div class="flex h-16 shrink-0 items-center px-5">
                <a href="{{ $overviewUrl }}"><x-logo /></a>
            </div>

            @if ($business)
                <div class="px-3 pb-2">
                    <x-business-switcher :current="$business" />
                </div>
            @endif

            <nav class="flex flex-1 flex-col gap-1 overflow-y-auto px-3 py-3" aria-label="{{ __('Main') }}">
                <x-nav.link icon="home" :href="$overviewUrl" :active="request()->routeIs('dashboard', 'businesses.overview')">{{ __('Overview') }}</x-nav.link>
                @if ($business)
                    <x-nav.link icon="users" :href="route('businesses.team', $business)" :active="request()->routeIs('businesses.team')">{{ __('Team') }}</x-nav.link>
                @endif

                <p class="mt-6 mb-1 px-3 text-[0.7rem] font-semibold tracking-wider text-gray-400 uppercase">{{ __('Modules') }}</p>
                <x-nav.link icon="shield-check" soon>{{ __('Payments') }}</x-nav.link>
                <x-nav.link icon="document-text" soon>{{ __('Statements') }}</x-nav.link>
                <x-nav.link icon="receipt" soon>{{ __('Invoices') }}</x-nav.link>
            </nav>

            <div class="border-t border-gray-100 p-3">
                <div class="flex items-center gap-3 rounded-lg px-2 py-2">
                    <x-avatar :user="$user" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-gray-950">{{ $user->name }}</p>
                        <p class="truncate text-xs text-gray-500">{{ $user->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="grid size-8 place-items-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-700" title="{{ __('Log out') }}">
                            <x-icon name="logout" class="size-[1.15rem]" />
                            <span class="sr-only">{{ __('Log out') }}</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Mobile header --}}
        <header class="sticky top-0 z-10 flex h-14 items-center justify-between border-b border-gray-200 bg-white/90 px-4 backdrop-blur lg:hidden">
            <a href="{{ $overviewUrl }}"><x-logo /></a>

            <details class="relative">
                <summary class="list-none rounded-full [&::-webkit-details-marker]:hidden">
                    <x-avatar :user="$user" />
                    <span class="sr-only">{{ __('Account menu') }}</span>
                </summary>
                <div class="absolute right-0 mt-2 w-60 rounded-xl bg-white p-1.5 shadow-lg ring-1 ring-gray-200">
                    <div class="px-3 py-2">
                        <p class="truncate text-sm font-semibold">{{ $user->name }}</p>
                        <p class="truncate text-xs text-gray-500">{{ $user->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-gray-100 pt-1.5">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            <x-icon name="logout" class="size-4 text-gray-400" />
                            {{ __('Log out') }}
                        </button>
                    </form>
                </div>
            </details>
        </header>

        <div class="lg:pl-64">
            <main class="mx-auto flex w-full max-w-6xl flex-col gap-8 px-4 py-8 sm:px-8 lg:py-12">
                @if ($business)
                    <x-business-switcher :current="$business" class="-mb-2 lg:hidden" />
                @endif

                <div class="flex flex-col gap-1.5">
                    <h1 class="text-2xl font-semibold tracking-tight text-gray-950 sm:text-[1.75rem]">{{ $title }}</h1>

                    @if ($description)
                        <div class="text-[0.95rem] text-gray-500">{{ $description }}</div>
                    @endif
                </div>

                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Success message from flash() in resources/js/flash.js, or a session "toast" from the server --}}
    <div x-data="flashToast(@js(session('toast')))" class="pointer-events-none fixed inset-x-0 bottom-0 z-50 flex justify-center p-4 sm:justify-end sm:p-6" aria-live="polite">
        <div
            x-cloak
            x-show="visible"
            x-transition:enter="transition duration-200 ease-out"
            x-transition:enter-start="translate-y-2 opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            x-transition:leave="transition duration-150 ease-in"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl bg-gray-950 py-3 pr-3 pl-4 text-sm text-white shadow-lg ring-1 ring-black/5"
            role="status"
        >
            <x-icon name="check-circle" class="mt-px size-5 text-brand-300" />
            <p class="flex-1 pt-px font-medium" x-text="message"></p>
            <button type="button" @click="dismiss" class="grid size-6 place-items-center rounded-md text-gray-400 hover:bg-white/10 hover:text-white">
                <x-icon name="x-mark" class="size-4" />
                <span class="sr-only">{{ __('Dismiss') }}</span>
            </button>
        </div>
    </div>
</x-layouts.document>
