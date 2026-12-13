@props(['icon', 'title', 'description', 'state' => 'upcoming', 'href' => null, 'action' => null])

<li @class([
    'flex items-center gap-4 px-6 py-4',
    'bg-brand-50/40 dark:bg-brand-500/10' => $state === 'current',
])>
    @if ($state === 'done')
        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-600 text-white">
            <x-icon name="check" class="size-4" stroke-width="2.5" />
        </span>
    @else
        <span @class([
            'grid size-9 shrink-0 place-items-center rounded-full ring-1',
            'bg-white dark:bg-gray-900 text-brand-700 dark:text-brand-400 shadow-xs ring-brand-600/30' => $state === 'current',
            'bg-gray-50 dark:bg-white/5 text-gray-400 dark:text-gray-500 ring-gray-200 dark:ring-white/10' => $state === 'upcoming',
        ])>
            <x-icon :name="$icon" class="size-[1.1rem]" />
        </span>
    @endif

    <div class="min-w-0 flex-1">
        <p @class([
            'text-sm font-semibold',
            'text-gray-400 dark:text-gray-500 line-through decoration-gray-300' => $state === 'done',
            'text-gray-950 dark:text-white' => $state !== 'done',
        ])>{{ $title }}</p>
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>
    </div>

    @if ($state === 'current' && $href)
        <a href="{{ $href }}" class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg bg-brand-700 dark:bg-brand-600 px-3.5 text-sm font-semibold text-white shadow-[inset_0_1px_0_0_rgb(255_255_255/0.14),0_1px_2px_0_rgb(0_0_0/0.1)] ring-1 ring-brand-800 dark:ring-brand-500 transition hover:bg-brand-800 dark:hover:bg-brand-500">
            {{ $action }}
            <x-icon name="arrow-right" class="size-4" />
        </a>
    @elseif ($state === 'current')
        <span class="hidden shrink-0 rounded-full bg-white dark:bg-gray-900 px-2.5 py-1 text-xs font-medium text-gray-500 dark:text-gray-400 ring-1 ring-gray-200 dark:ring-white/10 sm:inline">
            {{ __('Coming soon') }}
        </span>
    @elseif ($state === 'done')
        <span class="hidden shrink-0 text-xs font-medium text-brand-700 dark:text-brand-400 sm:inline">{{ __('Done') }}</span>
    @endif
</li>
