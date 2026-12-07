@props(['name', 'label', 'type' => 'text', 'value' => null])

<div class="flex flex-col gap-1.5">
    <label for="{{ $name }}" class="text-sm font-medium">{{ $label }}</label>

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->class([
            'w-full rounded-lg border bg-white px-3 py-2 text-base shadow-xs focus:outline-none focus:ring-2 focus:ring-emerald-600/40 sm:text-sm dark:bg-gray-950',
            'border-red-500 dark:border-red-400' => $errors->has($name),
            'border-gray-300 dark:border-gray-700' => ! $errors->has($name),
        ]) }}
    >

    @error($name)
        <p id="{{ $name }}-error" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>
