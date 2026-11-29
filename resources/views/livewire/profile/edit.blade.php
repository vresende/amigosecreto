<div class="space-y-4">
    <x-app.top-bar :title="__('Perfil')" />

    <x-app.card :title="__('Dados pessoais')">
        <form wire:submit="updateProfile" class="space-y-4">
            <x-ts-input label="{{ __('Nome') }}" wire:model="name" autocomplete="name" />
            <x-ts-input label="{{ __('E-mail') }}" wire:model="email" type="email" autocomplete="email"
                        hint="{{ $verified ? __('E-mail confirmado') : __('E-mail ainda não confirmado') }}" />
            <x-ts-button submit text="{{ __('Salvar') }}" loading="updateProfile" block />
        </form>
    </x-app.card>

    <x-app.card :title="__('Alterar senha')">
        <form wire:submit="updatePassword" class="space-y-4">
            <x-ts-password label="{{ __('Senha atual') }}" wire:model="current_password" autocomplete="current-password" />
            <x-ts-password label="{{ __('Nova senha') }}" wire:model="new_password" autocomplete="new-password" />
            <x-ts-password label="{{ __('Confirme a nova senha') }}" wire:model="new_password_confirmation" autocomplete="new-password" />
            <x-ts-button submit text="{{ __('Alterar senha') }}" loading="updatePassword" block />
        </form>
    </x-app.card>

    <x-app.card :title="__('Aparência')">
        <div class="grid grid-cols-3 gap-2" x-data role="radiogroup" aria-label="{{ __('Tema') }}">
            @foreach (['light' => [__('Claro'), 'sun'], 'dark' => [__('Escuro'), 'moon'], 'system' => [__('Sistema'), 'device-phone-mobile']] as $value => [$label, $icon])
                <button type="button" role="radio" x-on:click="$store.theme.set('{{ $value }}')"
                        :aria-checked="$store.theme.value === '{{ $value }}'"
                        :class="$store.theme.value === '{{ $value }}' ? 'border-primary-500 text-primary-500' : 'border-line text-body'"
                        class="flex flex-col items-center gap-1 rounded-lg border-2 py-3 text-sm font-medium">
                    <x-ts-icon :name="$icon" class="size-5" />
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </x-app.card>

    <section class="app-card space-y-2 p-5">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ts-button submit text="{{ __('Sair da conta') }}" icon="arrow-right-on-rectangle" color="primary" outline block />
        </form>
        <button type="button" wire:click="$set('confirmingDelete', true)" class="w-full py-2 text-sm font-medium text-danger">{{ __('Excluir conta') }}</button>
    </section>

    <x-ts-slide wire="confirmingDelete" id="confirm-delete" bottom :title="__('Excluir conta?')">
        <p class="mb-4 text-sm">{{ __('Seus grupos e participações serão apagados. Isso não pode ser desfeito.') }}</p>
        <x-ts-password label="{{ __('Confirme sua senha') }}" wire:model="delete_password" autocomplete="current-password" />
        <x-slot:footer unwrapped>
            <div class="grid grid-cols-2 gap-2">
                <x-ts-button wire:click="$set('confirmingDelete', false)" text="{{ __('Voltar') }}" outline block />
                <x-ts-button wire:click="deleteAccount" text="{{ __('Excluir') }}" color="red" loading="deleteAccount" block />
            </div>
        </x-slot:footer>
    </x-ts-slide>
</div>
