@props(['inverted' => false])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span @class([
        'grid size-8 place-items-center rounded-[0.6rem] shadow-sm',
        'bg-brand-700 text-white ring-1 ring-brand-800' => ! $inverted,
        'bg-white text-brand-700 ring-1 ring-white/30' => $inverted,
    ])>
        <svg viewBox="0 0 24 24" fill="none" class="size-[1.15rem]" aria-hidden="true">
            <path d="M12 2.75 4.75 5.5v5.75c0 4.6 3.05 8.6 7.25 9.99 4.2-1.39 7.25-5.39 7.25-9.99V5.5L12 2.75Z" fill="currentColor" fill-opacity=".16" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
            <path d="m8.75 12.25 2.25 2.25 4.25-4.75" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </span>
    <span @class([
        'text-[1.05rem] font-semibold tracking-tight',
        'text-gray-950 dark:text-white' => ! $inverted,
        'text-white' => $inverted,
    ])>{{ config('app.name') }}</span>
</span>
