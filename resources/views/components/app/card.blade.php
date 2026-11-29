@props(['title' => null, 'subtitle' => null])
<section {{ $attributes->class('app-card p-5') }}>
    @if ($title || isset($actions))
        <div class="mb-4 flex items-start justify-between gap-3">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-lg font-semibold">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="text-sm text-muted">{{ $subtitle }}</p>
                @endif
            </div>
            {{ $actions ?? '' }}
        </div>
    @endif
    {{ $slot }}
</section>
