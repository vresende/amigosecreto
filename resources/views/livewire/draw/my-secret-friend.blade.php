<div class="space-y-4">
    <x-app.top-bar :title="__('Meu amigo secreto')" :back="route('groups.show', $group)" />

    @php($receiver = $this->receiver)

    <section x-data="{ revealed: false }" class="app-card overflow-hidden">
        <button type="button" x-show="! revealed" x-on:click="revealed = true"
                class="flex w-full flex-col items-center gap-3 bg-gradient-to-br from-primary-500 to-primary-700 px-6 py-14 text-white">
            <x-ts-icon name="gift" class="size-14" />
            <span class="text-lg font-semibold">{{ __('Toque para revelar') }}</span>
            <span class="text-sm text-white/80">{{ __('Confira se ninguém está olhando 👀') }}</span>
        </button>

        <div x-show="revealed" x-cloak x-transition.opacity class="p-6 text-center">
            <p class="text-sm text-muted">{{ __('Você tirou') }}</p>
            <x-app.avatar :name="$receiver->user->name" size="lg" class="mx-auto my-3" />
            <h2 class="text-2xl font-bold">{{ $receiver->user->name }}</h2>
            <div x-data="copyText(@js($receiver->user->email), @js(__('E-mail copiado')))" class="mt-1">
                <button type="button" x-on:click="copy" class="inline-flex items-center gap-1 text-sm text-primary-500">
                    {{ $receiver->user->email }} <x-ts-icon name="clipboard-document" class="size-4" />
                </button>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-3 text-left">
                <div class="rounded-lg bg-app-bg p-3">
                    <p class="text-xs text-muted">{{ __('Data') }}</p>
                    <p class="font-semibold text-heading">{{ $group->event_date->format('d/m/Y') }}</p>
                    <p class="text-xs text-muted">{{ trans_choice('{0} É hoje!|{1} Falta 1 dia|[2,*] Faltam :count dias', $group->daysUntilEvent(), ['count' => $group->daysUntilEvent()]) }}</p>
                </div>
                <div class="rounded-lg bg-app-bg p-3">
                    <p class="text-xs text-muted">{{ __('Presente') }}</p>
                    <p class="text-sm font-semibold text-heading">{{ $group->valueRange() }}</p>
                </div>
            </div>
        </div>
    </section>

    <x-app.card :title="__('Lista de desejos de :name', ['name' => $receiver->user->firstName()])">
        <ul class="space-y-2">
            @forelse ($receiver->wishlistItems as $item)
                <li>
                    <a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer nofollow"
                       class="flex items-center gap-3 rounded-lg bg-app-bg p-3">
                        <span class="tonal-primary inline-flex size-9 shrink-0 items-center justify-center rounded-lg"><x-ts-icon name="link" class="size-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium text-heading">{{ $item->displayLabel() }}</span>
                            <span class="block truncate text-xs text-muted">{{ $item->domain() }}</span>
                        </span>
                        <x-ts-icon name="arrow-top-right-on-square" class="size-5 text-muted" />
                    </a>
                </li>
            @empty
                <li class="text-sm text-muted">{{ __('Ainda sem itens na lista.') }}</li>
            @endforelse
        </ul>
    </x-app.card>

    <p class="text-center text-sm text-muted">🤫 {{ __('Guarde segredo!') }}</p>
</div>
