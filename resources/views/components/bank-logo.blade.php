@props(['bank'])

{{-- The bank's logo, or a coloured initials badge when we don't have one. Size it with a size-* class. --}}

@if ($logoUrl = $bank->logoUrl())
    <img
        src="{{ $logoUrl }}"
        alt=""
        loading="lazy"
        {{ $attributes->merge(['class' => 'size-10 shrink-0 rounded-xl bg-white object-cover ring-1 ring-gray-200 dark:ring-white/10']) }}
    >
@else
    <span {{ $attributes->merge(['class' => 'grid size-10 shrink-0 place-items-center rounded-xl text-[0.7rem] font-bold tracking-wide text-white shadow-xs '.$bank->badgeColour()]) }} aria-hidden="true">
        {{ $bank->initials() }}
    </span>
@endif
