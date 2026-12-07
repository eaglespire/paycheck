@props(['user'])

<span {{ $attributes->merge(['class' => 'grid size-9 shrink-0 place-items-center rounded-full bg-brand-100 text-xs font-semibold text-brand-800 ring-2 ring-white']) }}>
    {{ $user->initials() }}
</span>
