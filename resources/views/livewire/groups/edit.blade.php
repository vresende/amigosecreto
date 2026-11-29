<div>
    <x-app.top-bar :title="__('Editar amigo secreto')" :back="route('groups.show', $group)" />

    <form wire:submit="save" class="space-y-4">
        <x-app.card :title="__('Dados do evento')">
            @include('livewire.groups.partials.details-fields', ['editing' => true])
        </x-app.card>
        <x-app.card :title="__('Valor do presente')">
            @include('livewire.groups.partials.value-fields')
        </x-app.card>
        <x-ts-button submit text="{{ __('Salvar alterações') }}" loading="save" block lg />
    </form>
</div>
