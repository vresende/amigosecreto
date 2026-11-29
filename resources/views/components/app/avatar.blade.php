@props(['name', 'size' => 'md'])
@php
    $colors = ['primary', 'success', 'warning', 'danger', 'info', 'secondary'];
    $color = $colors[crc32($name) % count($colors)];
    $initials = collect(preg_split('/\s+/u', trim($name)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp
<span {{ $attributes->class([
    'inline-flex shrink-0 items-center justify-center rounded-full font-semibold',
    'size-8 text-xs' => $size === 'sm',
    'size-10 text-sm' => $size === 'md',
    'size-20 text-2xl' => $size === 'lg',
    'tonal-primary' => $color === 'primary',
    'tonal-success' => $color === 'success',
    'tonal-warning' => $color === 'warning',
    'tonal-danger' => $color === 'danger',
    'tonal-info' => $color === 'info',
    'tonal-secondary' => $color === 'secondary',
]) }} data-color="{{ $color }}" aria-hidden="true">{{ $initials }}</span>
