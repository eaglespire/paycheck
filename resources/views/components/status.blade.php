@props(['message'])

@if ($message)
    <div role="status" {{ $attributes->merge(['class' => 'flex items-start gap-2.5 rounded-lg bg-brand-50 dark:bg-brand-500/10 px-3.5 py-3 text-sm text-brand-800 dark:text-brand-300 ring-1 ring-brand-600/15 dark:ring-brand-400/20']) }}>
        <x-icon name="check-circle" class="size-5 text-brand-600 dark:text-brand-400" />
        <span>{{ $message }}</span>
    </div>
@endif
