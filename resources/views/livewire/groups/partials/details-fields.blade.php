<div class="space-y-4">
    <x-ts-input label="{{ __('Título') }}" wire:model="form.title" placeholder="{{ __('Ex.: Natal da Família') }}" maxlength="80" />
    <x-ts-input label="{{ __('Data do evento') }}" wire:model="form.eventDate" type="date" min="{{ now()->toDateString() }}" />
    <x-ts-textarea label="{{ __('Descrição (opcional)') }}" wire:model="form.description" maxlength="500" count resize-auto />
    <div class="rounded-lg bg-app-bg p-3">
        <x-ts-toggle wire:model="form.ownerParticipates" label="{{ __('Eu também participo') }}" />
        @isset($editing)
            <p class="mt-2 text-xs text-muted" x-show="! $wire.form.ownerParticipates" x-cloak>{{ __('Ao desmarcar, sua lista de desejos neste grupo será apagada.') }}</p>
        @endisset
    </div>
</div>
