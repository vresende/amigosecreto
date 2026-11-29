@php
    $items = [
        ['route' => 'home', 'match' => ['home', 'groups.*', 'wishlist.*', 'draw.*'], 'label' => __('Início'), 'icon' => 'home'],
        ['route' => 'profile.edit', 'match' => ['profile.*'], 'label' => __('Perfil'), 'icon' => 'user-circle'],
    ];
@endphp
<nav aria-label="{{ __('Navegação principal') }}"
     class="safe-bottom fixed inset-x-0 bottom-0 z-40 border-t border-line bg-surface/95 backdrop-blur">
    <div class="mx-auto grid h-16 max-w-[640px] grid-cols-3 items-center">
        @foreach ($items as $index => $item)
            @if ($index === 1)
                <div class="flex justify-center">
                    <a href="{{ route('groups.create') }}" wire:navigate aria-label="{{ __('Novo amigo secreto') }}"
                       class="-mt-8 inline-flex size-14 items-center justify-center rounded-full bg-primary-500 text-white shadow-primary ring-4 ring-app-bg transition active:scale-95">
                        <x-ts-icon name="plus" class="size-7" />
                    </a>
                </div>
            @endif
            @php($active = request()->routeIs(...$item['match']))
            <a href="{{ route($item['route']) }}" wire:navigate
               @if ($active) aria-current="page" @endif
               @class([
                   'flex h-full flex-col items-center justify-center gap-0.5 text-xs font-medium',
                   'text-primary-500' => $active,
                   'text-muted' => ! $active,
               ])>
                <x-ts-icon :name="$item['icon']" class="size-6" />
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>
</nav>
