@props(['done', 'label', 'warning' => false])
<li class="flex items-start gap-3 py-2">
    <span @class([
        'mt-0.5 inline-flex size-6 shrink-0 items-center justify-center rounded-full',
        'tonal-success' => $done,
        'tonal-warning' => ! $done && $warning,
        'tonal-danger' => ! $done && ! $warning,
    ])>
        <x-ts-icon :name="$done ? 'check' : ($warning ? 'exclamation-triangle' : 'x-mark')" class="size-4" />
    </span>
    <div class="min-w-0 flex-1 text-sm">
        <p @class(['font-medium', 'text-heading' => $done, 'text-body' => ! $done]) data-done="{{ $done ? 'true' : 'false' }}">{{ $label }}</p>
        {{ $slot }}
    </div>
</li>
