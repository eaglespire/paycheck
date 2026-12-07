@props(['name', 'label', 'type' => 'text', 'value' => null])

<div class="flex flex-col gap-2">
    <div class="flex items-center justify-between gap-4">
        <label for="{{ $name }}" class="text-sm font-medium text-gray-800">{{ $label }}</label>

        @isset($corner)
            <span class="text-sm">{{ $corner }}</span>
        @endisset
    </div>

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->class([
            'block h-11 w-full rounded-lg border bg-white px-3.5 text-base text-gray-950 shadow-xs transition placeholder:text-gray-400 focus:ring-4 focus:outline-none',
            'border-red-400 focus:border-red-500 focus:ring-red-500/10' => $errors->has($name),
            'border-gray-300 hover:border-gray-400 focus:border-brand-600 focus:ring-brand-600/15' => ! $errors->has($name),
        ]) }}
    >

    @error($name)
        <p id="{{ $name }}-error" class="flex items-start gap-1.5 text-sm text-red-600">
            <x-icon name="exclamation-circle" class="mt-px size-4" />
            {{ $message }}
        </p>
    @enderror
</div>
