@props(['values'])

{{--
    A small area chart of a running balance, drawn as plain SVG. It stretches
    to fill its box; size it with h-* and colour it with text-*.
    Needs at least two values.
--}}

@php
    $values = array_values($values);
    $width = 600;
    $height = 120;
    $padding = 8;

    $min = min($values);
    $max = max($values);
    $range = max(1, $max - $min);
    $last = max(1, count($values) - 1);

    $points = array_map(fn (int $value, int $index): array => [
        round($index / $last * $width, 2),
        round($padding + (1 - ($value - $min) / $range) * ($height - 2 * $padding), 2),
    ], $values, array_keys($values));

    $line = 'M'.implode(' L', array_map(fn (array $point): string => $point[0].','.$point[1], $points));
    $area = $line.' L'.$width.','.$height.' L0,'.$height.' Z';
    $gradient = 'balance-fill-'.\Illuminate\Support\Str::random(6);
@endphp

<svg viewBox="0 0 {{ $width }} {{ $height }}" preserveAspectRatio="none" {{ $attributes->merge(['class' => 'w-full overflow-visible']) }} aria-hidden="true">
    <defs>
        <linearGradient id="{{ $gradient }}" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="currentColor" stop-opacity="0.22" />
            <stop offset="100%" stop-color="currentColor" stop-opacity="0" />
        </linearGradient>
    </defs>
    <path d="{{ $area }}" fill="url(#{{ $gradient }})" />
    <path d="{{ $line }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
</svg>
