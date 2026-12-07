@props(['icon', 'title', 'description', 'status' => null])

<article {{ $attributes->merge(['class' => 'group flex flex-col overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-200']) }}>
    {{-- Illustrative preview of the module, not live data --}}
    <div class="relative h-40 overflow-hidden border-b border-gray-100 bg-gradient-to-b from-gray-50 to-white px-5 pt-5" aria-hidden="true">
        {{ $preview }}
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-10 bg-gradient-to-t from-white"></div>
    </div>

    <div class="flex flex-1 flex-col gap-1.5 p-5">
        <div class="flex items-center justify-between gap-3">
            <h3 class="flex items-center gap-2 text-sm font-semibold text-gray-950">
                <x-icon :name="$icon" class="size-[1.1rem] text-brand-700" />
                {{ $title }}
            </h3>
            @if ($status)
                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[0.7rem] font-medium text-gray-500">{{ $status }}</span>
            @endif
        </div>
        <p class="text-sm leading-relaxed text-gray-500">{{ $description }}</p>
    </div>
</article>
