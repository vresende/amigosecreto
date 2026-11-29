@props(['icon' => 'gift', 'title', 'description' => null])
<div {{ $attributes->class('app-card flex flex-col items-center gap-3 px-6 py-10 text-center') }}>
    <span class="tonal-primary inline-flex size-16 items-center justify-center rounded-full">
        <x-ts-icon :name="$icon" class="size-8" />
    </span>
    <h2 class="text-lg font-semibold">{{ $title }}</h2>
    @if ($description)
        <p class="text-sm text-muted">{{ $description }}</p>
    @endif
    {{ $slot }}
</div>
