@props(['show', 'label' => null])

{{--
    A modal dialog bound to an Alpine boolean in the parent scope.

    <div x-data="{ inviting: false }">
        <x-dialog show="inviting" :label="__('Invite someone')">...</x-dialog>
    </div>

    Clicking the backdrop closes it. The parent should close it on Escape.
--}}

<template x-teleport="body">
    <div x-cloak x-show="{{ $show }}" class="fixed inset-0 z-40 flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" @if ($label) aria-label="{{ $label }}" @endif>
        <div x-show="{{ $show }}" x-transition.opacity class="absolute inset-0 bg-gray-950/40 backdrop-blur-[2px] dark:bg-black/60" @click="{{ $show }} = false"></div>

        <div
            x-show="{{ $show }}"
            x-transition:enter="transition duration-200 ease-out"
            x-transition:enter-start="translate-y-2 opacity-0 sm:scale-95"
            x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
            {{ $attributes->merge(['class' => 'relative max-h-[calc(100vh-2rem)] w-full max-w-md overflow-y-auto rounded-2xl bg-white shadow-xl ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10']) }}
        >
            {{ $slot }}
        </div>
    </div>
</template>
