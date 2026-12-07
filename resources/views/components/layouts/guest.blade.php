@props(['title'])

<x-layouts.document :title="$title">
    <main class="flex min-h-screen flex-col items-center justify-center gap-6 px-4 py-10">
        <a href="{{ route('home') }}" class="text-xl font-semibold tracking-tight">
            {{ config('app.name') }}
        </a>

        <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-gray-800">
            <h1 class="mb-6 text-lg font-semibold">{{ $title }}</h1>

            {{ $slot }}
        </div>

        @isset($footer)
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ $footer }}</p>
        @endisset
    </main>
</x-layouts.document>
