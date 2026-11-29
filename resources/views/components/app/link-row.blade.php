@props(['href', 'icon', 'label', 'hint' => null])
<a href="{{ $href }}" wire:navigate {{ $attributes->class('flex items-center gap-3 px-1 py-3') }}>
    <span class="tonal-primary inline-flex size-10 items-center justify-center rounded-lg">
        <x-ts-icon :name="$icon" class="size-5" />
    </span>
    <span class="min-w-0 flex-1">
        <span class="block font-medium text-heading">{{ $label }}</span>
        @if ($hint)
            <span class="block text-xs text-muted">{{ $hint }}</span>
        @endif
    </span>
    <x-ts-icon name="chevron-right" class="size-5 text-muted" />
</a>
