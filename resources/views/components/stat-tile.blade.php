@props(['label', 'icon'])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-3 rounded-2xl bg-white dark:bg-gray-900 p-5 shadow-xs ring-1 ring-gray-200 dark:ring-white/10']) }}>
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $label }}</p>
        <span class="grid size-8 place-items-center rounded-lg bg-gray-50 dark:bg-white/5 text-gray-400 dark:text-gray-500 ring-1 ring-gray-100 dark:ring-white/10">
            <x-icon :name="$icon" class="size-4" />
        </span>
    </div>
    {{ $slot }}
</div>
