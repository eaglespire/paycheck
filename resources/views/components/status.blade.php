@props(['message'])

@if ($message)
    <div role="status" {{ $attributes->merge(['class' => 'rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200']) }}>
        {{ $message }}
    </div>
@endif
