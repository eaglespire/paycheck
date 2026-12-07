@props(['icon', 'title', 'description'])

<article {{ $attributes->merge(['class' => 'flex flex-col gap-4 rounded-2xl bg-white p-5 shadow-xs ring-1 ring-gray-200']) }}>
    <div class="flex items-center justify-between">
        <span class="grid size-10 place-items-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-600/10">
            <x-icon :name="$icon" />
        </span>
        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[0.7rem] font-medium text-gray-500">{{ __('After setup') }}</span>
    </div>

    <div class="flex flex-col gap-1">
        <h3 class="text-sm font-semibold text-gray-950">{{ $title }}</h3>
        <p class="text-sm leading-relaxed text-gray-500">{{ $description }}</p>
    </div>
</article>
