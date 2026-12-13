@props(['icon', 'href' => null, 'active' => false, 'soon' => false])

@php
    $classes = \Illuminate\Support\Arr::toCssClasses([
        'group flex h-9 items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium transition',
        'bg-white text-gray-950 shadow-xs ring-1 ring-gray-200/80 dark:bg-white/10 dark:text-white dark:ring-white/10' => $active,
        'text-gray-600 hover:bg-gray-200/50 hover:text-gray-950 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-white' => ! $active && ! $soon,
        'cursor-default text-gray-400 dark:text-gray-600' => $soon,
    ]);
@endphp

@if ($soon || ! $href)
    <span {{ $attributes->merge(['class' => $classes]) }}>
        <x-icon :name="$icon" class="size-[1.15rem] text-gray-300 dark:text-gray-700" />
        <span class="flex-1">{{ $slot }}</span>
        @if ($soon)
            <span class="rounded-md bg-gray-200/60 px-1.5 py-0.5 text-[0.65rem] font-semibold text-gray-500 dark:bg-white/5 dark:text-gray-500">{{ __('Soon') }}</span>
        @endif
    </span>
@else
    <a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes]) }}>
        <x-icon :name="$icon" @class(['size-[1.15rem]', 'text-brand-700 dark:text-brand-400' => $active, 'text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300' => ! $active]) />
        <span class="flex-1">{{ $slot }}</span>
    </a>
@endif
