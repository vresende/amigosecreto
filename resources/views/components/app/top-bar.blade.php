@props(['title', 'back' => null])
<header class="safe-top sticky top-0 z-30 -mx-4 mb-4 bg-app-bg/90 px-4 backdrop-blur">
    <div class="flex h-14 items-center gap-2">
        @if ($back)
            <a href="{{ $back }}" wire:navigate aria-label="{{ __('Voltar') }}"
               class="-ml-2 inline-flex size-11 items-center justify-center rounded-full text-heading hover:bg-surface">
                <x-ts-icon name="arrow-left" class="size-6" />
            </a>
        @endif
        <h1 class="min-w-0 flex-1 truncate text-[22px] font-semibold">{{ $title }}</h1>
        {{ $actions ?? '' }}
    </div>
</header>
