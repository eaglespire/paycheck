@props(['name', 'label', 'type' => 'text', 'value' => null, 'model' => null, 'optional' => false, 'hint' => null])

{{--
    Two modes:
    - Classic form posts: errors and old input come from the session.
    - Alpine API forms: pass model="form.name"; errors come from the "errors" object of apiForm().
--}}

@php
    $baseClasses = 'block h-11 w-full rounded-lg border bg-white px-3.5 text-base text-gray-950 shadow-xs transition placeholder:text-gray-400 focus:ring-4 focus:outline-none dark:bg-white/5 dark:text-white dark:placeholder:text-gray-500';
    $okClasses = 'border-gray-300 hover:border-gray-400 focus:border-brand-600 focus:ring-brand-600/15 dark:border-white/15 dark:hover:border-white/25 dark:focus:border-brand-500';
    $errorClasses = 'border-red-400 focus:border-red-500 focus:ring-red-500/10';
    $alpineErrorClasses = 'border-red-400! focus:border-red-500! focus:ring-red-500/10!';
    $hasServerError = ! $model && $errors->has($name);
@endphp

<div class="flex flex-col gap-2">
    <div class="flex items-center justify-between gap-4">
        <label for="{{ $name }}" class="text-sm font-medium text-gray-800 dark:text-gray-200">
            {{ $label }}
            @if ($optional)
                <span class="font-normal text-gray-400 dark:text-gray-500">({{ __('optional') }})</span>
            @endif
        </label>

        @isset($corner)
            <span class="text-sm">{{ $corner }}</span>
        @endisset
    </div>

    @if ($model)
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="{{ $type }}"
            x-model="{{ $model }}"
            :aria-invalid="hasError('{{ $name }}')"
            aria-describedby="{{ $name }}-error"
            :class="hasError('{{ $name }}') && '{{ $alpineErrorClasses }}'"
            {{ $attributes->class([$baseClasses, $okClasses]) }}
        >
    @else
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
            @if ($hasServerError) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
            {{ $attributes->class([$baseClasses, $errorClasses => $hasServerError, $okClasses => ! $hasServerError]) }}
        >
    @endif

    @if ($hint)
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $hint }}</p>
    @endif

    @if ($model)
        <p id="{{ $name }}-error" x-cloak x-show="hasError('{{ $name }}')" class="flex items-start gap-1.5 text-sm text-red-600">
            <x-icon name="exclamation-circle" class="mt-px size-4" />
            <span x-text="errors['{{ $name }}']"></span>
        </p>
    @elseif ($hasServerError)
        <p id="{{ $name }}-error" class="flex items-start gap-1.5 text-sm text-red-600">
            <x-icon name="exclamation-circle" class="mt-px size-4" />
            {{ $errors->first($name) }}
        </p>
    @endif
</div>
