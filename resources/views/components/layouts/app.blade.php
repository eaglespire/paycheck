@props(['title', 'description' => null, 'business' => null, 'eyebrow' => null])

<x-layouts.document :title="$title" class="bg-gray-100/80 dark:bg-black">
    <div x-data="{ navOpen: false }" @keydown.escape.window="navOpen = false" class="min-h-full">
        {{-- Desktop sidebar --}}
        <aside class="fixed inset-y-0 left-0 hidden w-64 lg:block">
            <x-app-sidebar :business="$business" />
        </aside>

        {{-- Mobile header --}}
        <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-gray-200 bg-white/90 px-4 backdrop-blur lg:hidden dark:border-white/10 dark:bg-gray-950/90">
            <button type="button" @click="navOpen = true" class="-ml-1.5 grid size-9 place-items-center rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/10" :aria-expanded="navOpen">
                <x-icon name="bars-3" />
                <span class="sr-only">{{ __('Open menu') }}</span>
            </button>
            <x-logo />
        </header>

        {{-- Mobile menu --}}
        <div x-cloak x-show="navOpen" class="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true" aria-label="{{ __('Menu') }}">
            <div x-show="navOpen" x-transition.opacity class="absolute inset-0 bg-gray-950/40 backdrop-blur-[2px]" @click="navOpen = false"></div>

            <div
                x-show="navOpen"
                x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="-translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition duration-150 ease-in"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="-translate-x-full"
                class="relative h-full w-72 max-w-[85%] bg-gray-50 shadow-xl dark:bg-gray-950"
            >
                <button type="button" @click="navOpen = false" class="absolute top-3.5 right-3 grid size-9 place-items-center rounded-lg text-gray-500 hover:bg-gray-200/60 dark:text-gray-400 dark:hover:bg-white/10">
                    <x-icon name="x-mark" />
                    <span class="sr-only">{{ __('Close menu') }}</span>
                </button>

                <x-app-sidebar :business="$business" />
            </div>
        </div>

        {{-- Page --}}
        <div class="lg:py-2 lg:pr-2 lg:pl-64">
            <div class="min-h-[calc(100vh-3.5rem)] bg-white lg:min-h-[calc(100vh-1rem)] lg:rounded-2xl lg:shadow-xs lg:ring-1 lg:ring-gray-200/80 dark:bg-gray-950 dark:lg:ring-white/10">
                <main class="mx-auto flex w-full max-w-6xl flex-col gap-8 px-4 py-8 sm:px-8 lg:py-10">
                    @if ($business)
                        <x-subscription-notice :business="$business" />
                    @endif

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div class="flex min-w-0 flex-col gap-1.5">
                            @if ($eyebrow)
                                <div class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $eyebrow }}</div>
                            @endif

                            <h1 class="text-2xl font-semibold tracking-tight text-gray-950 sm:text-[1.75rem] dark:text-white">{{ $title }}</h1>

                            @if ($description)
                                <div class="text-[0.95rem] text-gray-500 dark:text-gray-400">{{ $description }}</div>
                            @endif
                        </div>

                        @isset($actions)
                            <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
                        @endisset
                    </div>

                    {{ $slot }}
                </main>
            </div>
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
            class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl bg-gray-950 py-3 pr-3 pl-4 text-sm text-white shadow-lg ring-1 ring-black/5 dark:bg-gray-800 dark:ring-white/10"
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
