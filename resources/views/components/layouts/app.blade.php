@props(['title', 'description' => null])

@php
    $user = auth()->user();
@endphp

<x-layouts.document :title="$title" class="bg-gray-50">
    <div class="min-h-full">
        {{-- Desktop sidebar --}}
        <aside class="fixed inset-y-0 left-0 hidden w-64 flex-col border-r border-gray-200 bg-white lg:flex">
            <div class="flex h-16 shrink-0 items-center px-5">
                <a href="{{ route('dashboard') }}"><x-logo /></a>
            </div>

            <nav class="flex flex-1 flex-col gap-1 overflow-y-auto px-3 py-3" aria-label="{{ __('Main') }}">
                <x-nav.link icon="home" :href="route('dashboard')" :active="request()->routeIs('dashboard')">{{ __('Overview') }}</x-nav.link>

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
            <a href="{{ route('dashboard') }}"><x-logo /></a>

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
                <div class="flex flex-col gap-1.5">
                    <h1 class="text-2xl font-semibold tracking-tight text-gray-950 sm:text-[1.75rem]">{{ $title }}</h1>

                    @if ($description)
                        <p class="text-[0.95rem] text-gray-500">{{ $description }}</p>
                    @endif
                </div>

                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.document>
