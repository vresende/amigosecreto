@props(['size' => 'lg'])
<span @class([
    'tonal-primary inline-flex items-center justify-center rounded-full',
    'size-16' => $size === 'lg',
    'size-10' => $size === 'sm',
])>
    <x-ts-icon name="gift" @class(['size-8' => $size === 'lg', 'size-5' => $size === 'sm']) />
</span>
