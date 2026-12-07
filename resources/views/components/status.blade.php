@props(['message'])

@if ($message)
    <div role="status" {{ $attributes->merge(['class' => 'flex items-start gap-2.5 rounded-lg bg-brand-50 px-3.5 py-3 text-sm text-brand-800 ring-1 ring-brand-600/15']) }}>
        <x-icon name="check-circle" class="size-5 text-brand-600" />
        <span>{{ $message }}</span>
    </div>
@endif
