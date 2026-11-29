<div class="space-y-4">
    <div class="grid grid-cols-2 gap-3">
        <x-ts-currency label="{{ __('Valor mínimo') }}" wire:model="form.minValue" locale="pt-BR" symbol="R$" mutate inputmode="decimal" />
        <x-ts-currency label="{{ __('Valor máximo') }}" wire:model="form.maxValue" locale="pt-BR" symbol="R$" mutate inputmode="decimal" />
    </div>
    <div>
        <p class="mb-2 text-xs text-muted">{{ __('Sugestões rápidas') }}</p>
        <div class="flex flex-wrap gap-2">
            @foreach ([[30, 50], [50, 100], [100, 200]] as [$min, $max])
                <button type="button" wire:click="applyRange({{ $min }}, {{ $max }})"
                        class="tonal-primary rounded-full px-3 py-1.5 text-sm font-medium">R$ {{ $min }}–{{ $max }}</button>
            @endforeach
        </div>
    </div>
</div>
