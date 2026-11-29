<div class="space-y-4">
    <x-app.top-bar :title="__('Minha lista de desejos')" :back="route('groups.show', $group)" />

    <section class="app-card p-5">
        <p class="text-sm text-muted">{{ $group->title }}</p>
        <p class="font-medium text-heading">{{ __('Escolha presentes entre :range', ['range' => $group->valueRange()]) }}</p>
        <p class="mt-2 text-xs text-muted">{{ __('Adicione de :min a :max links (:count/:max). Quanto mais opções, mais fácil para o seu amigo secreto 😉', ['min' => $min, 'max' => $max, 'count' => $filled]) }}</p>
    </section>

    @if ($group->isDrawn())
        <div class="tonal-info rounded-card p-4 text-sm">
            {{ __('Seu amigo secreto já recebeu o e-mail com a lista do momento do sorteio, mas sempre verá a versão atualizada no app.') }}
        </div>
    @endif

    <form wire:submit="save" class="space-y-3">
        @foreach ($form->items as $index => $item)
            <div class="app-card p-4" wire:key="item-{{ $index }}">
                <div class="mb-3 flex items-center justify-between">
                    <span class="tonal-primary inline-flex size-7 items-center justify-center rounded-full text-sm font-semibold">{{ $index + 1 }}</span>
                    <div class="flex items-center gap-1">
                        <button type="button" wire:click="moveUp({{ $index }})" @disabled($index === 0) aria-label="{{ __('Mover para cima') }}"
                                class="inline-flex size-9 items-center justify-center rounded-full text-muted disabled:opacity-30"><x-ts-icon name="chevron-up" class="size-5" /></button>
                        <button type="button" wire:click="moveDown({{ $index }})" @disabled($index === count($form->items) - 1) aria-label="{{ __('Mover para baixo') }}"
                                class="inline-flex size-9 items-center justify-center rounded-full text-muted disabled:opacity-30"><x-ts-icon name="chevron-down" class="size-5" /></button>
                        <button type="button" wire:click="remove({{ $index }})" @disabled(count($form->items) <= $min) aria-label="{{ __('Remover item') }}"
                                class="inline-flex size-9 items-center justify-center rounded-full text-danger disabled:opacity-30"><x-ts-icon name="trash" class="size-5" /></button>
                    </div>
                </div>
                <div class="space-y-3">
                    <div class="flex items-end gap-2" x-data="pasteInto">
                        <div class="flex-1">
                            <x-ts-input label="{{ __('Link do produto') }}" wire:model="form.items.{{ $index }}.url" type="url" inputmode="url" placeholder="https://" />
                        </div>
                        <button type="button" x-show="supported" x-cloak x-on:click="paste('form.items.{{ $index }}.url')"
                                class="tonal-primary mb-0.5 inline-flex h-10 items-center rounded-md px-3 text-sm font-medium">{{ __('Colar') }}</button>
                    </div>
                    <x-ts-input label="{{ __('Apelido (opcional)') }}" wire:model="form.items.{{ $index }}.label" maxlength="80" placeholder="{{ __('Ex.: Fone de ouvido') }}" />
                </div>
            </div>
        @endforeach

        @error('form.items')
            <p class="text-sm text-danger" role="alert">{{ $message }}</p>
        @enderror

        @if (count($form->items) < $max)
            <button type="button" wire:click="add" class="flex w-full items-center justify-center gap-2 rounded-card border-2 border-dashed border-primary-300 py-3 text-sm font-semibold text-primary-500">
                <x-ts-icon name="plus" class="size-5" /> {{ __('Adicionar link') }}
            </button>
        @endif

        @if ($group->isOpen())
            <div class="app-card p-4">
                <x-ts-toggle id="ready-toggle" wire:model="form.ready" label="{{ __('Estou pronto(a) para o sorteio') }}" />
                <p class="mt-1.5 text-xs text-muted">{{ __('Marque quando terminar. O sorteio só acontece quando todos estiverem prontos, e você ainda poderá editar a lista depois.') }}</p>
            </div>
        @endif

        <div class="sticky bottom-24 pt-2">
            <x-ts-button submit text="{{ __('Salvar lista') }}" loading="save" block lg />
        </div>
    </form>
</div>
