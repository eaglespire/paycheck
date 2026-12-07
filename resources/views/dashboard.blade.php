<x-layouts.app :title="__('Dashboard')">
    <p class="text-gray-600 dark:text-gray-400">
        {{ __('Welcome, :name.', ['name' => auth()->user()->name]) }}
    </p>
</x-layouts.app>
