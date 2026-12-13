@props(['title', 'description' => null])

<x-layouts.document :title="$title" class="bg-white dark:bg-gray-950">
    <div class="flex min-h-full">
        <div class="flex flex-1 flex-col px-6 py-6 sm:px-10 lg:flex-none lg:basis-1/2 xl:basis-[46%]">
            <a href="{{ route('home') }}" class="self-start rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600">
                <x-logo />
            </a>

            <main class="mx-auto flex w-full max-w-[25rem] flex-1 flex-col justify-center py-12">
                <div class="mb-8 flex flex-col gap-2">
                    <h1 class="text-[1.75rem] leading-tight font-semibold tracking-tight text-gray-950 dark:text-white">{{ $title }}</h1>

                    @if ($description)
                        <p class="text-[0.95rem] leading-relaxed text-gray-500 dark:text-gray-400">{{ $description }}</p>
                    @endif
                </div>

                {{ $slot }}

                @isset($footer)
                    <p class="mt-8 border-t border-gray-100 dark:border-white/10 pt-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ $footer }}</p>
                @endisset
            </main>

            <p class="text-xs text-gray-400 dark:text-gray-500">&copy; {{ now()->year }} {{ config('app.name') }}. Built for Nigerian businesses.</p>
        </div>

        <x-auth.showcase class="hidden lg:flex" />
    </div>
</x-layouts.document>
