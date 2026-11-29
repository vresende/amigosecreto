@props(['icon', 'color' => 'primary', 'label', 'value'])
<div {{ $attributes->class('app-card flex flex-col gap-2 p-4') }}>
    <span @class([
        'inline-flex size-9 items-center justify-center rounded-lg',
        'tonal-primary' => $color === 'primary',
        'tonal-success' => $color === 'success',
        'tonal-warning' => $color === 'warning',
        'tonal-danger' => $color === 'danger',
        'tonal-info' => $color === 'info',
        'tonal-secondary' => $color === 'secondary',
    ])>
        <x-ts-icon :name="$icon" class="size-5" />
    </span>
    <span class="text-xl font-semibold text-heading">{{ $value }}</span>
    <span class="text-xs leading-tight text-muted">{{ $label }}</span>
</div>
