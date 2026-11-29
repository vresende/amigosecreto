<div class="app-card p-6">
    <h1 class="mb-6 text-xl font-semibold">{{ __('Criar nova senha') }}</h1>

    <form wire:submit="resetPassword" class="space-y-4">
        <x-ts-input label="{{ __('E-mail') }}" wire:model="email" type="email" autocomplete="email" />
        <x-ts-password label="{{ __('Nova senha') }}" wire:model="password" autocomplete="new-password" />
        <x-ts-password label="{{ __('Confirme a nova senha') }}" wire:model="password_confirmation" autocomplete="new-password" />
        <x-ts-button submit text="{{ __('Salvar nova senha') }}" loading="resetPassword" block lg />
    </form>
</div>
