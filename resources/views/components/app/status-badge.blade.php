@props(['status'])
<span {{ $attributes->class([
    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
    'tonal-primary' => $status->color() === 'primary',
    'tonal-success' => $status->color() === 'success',
    'tonal-warning' => $status->color() === 'warning',
    'tonal-danger' => $status->color() === 'danger',
    'tonal-secondary' => $status->color() === 'secondary',
]) }}>{{ $status->label() }}</span>
