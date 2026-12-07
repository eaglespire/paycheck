@props(['label', 'icon'])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-3 rounded-2xl bg-white p-5 shadow-xs ring-1 ring-gray-200']) }}>
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm font-medium text-gray-500">{{ $label }}</p>
        <span class="grid size-8 place-items-center rounded-lg bg-gray-50 text-gray-400 ring-1 ring-gray-100">
            <x-icon :name="$icon" class="size-4" />
        </span>
    </div>
    {{ $slot }}
</div>
