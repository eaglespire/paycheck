@props(['title'])

<x-layouts.document :title="$title">
    <header class="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-3">
            <a href="{{ route('dashboard') }}" class="font-semibold tracking-tight">
                {{ config('app.name') }}
            </a>

            <div class="flex items-center gap-4 text-sm">
                <span class="hidden text-gray-600 sm:inline dark:text-gray-400">{{ auth()->user()->name }}</span>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="font-medium text-gray-700 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white">
                        {{ __('Log out') }}
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto flex max-w-5xl flex-col gap-6 px-4 py-8">
        <h1 class="text-2xl font-semibold">{{ $title }}</h1>

        {{ $slot }}
    </main>
</x-layouts.document>
