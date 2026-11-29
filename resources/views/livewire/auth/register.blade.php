<div class="app-card p-6">
    <h1 class="text-xl font-semibold">{{ __('Crie sua conta 🎁') }}</h1>
    <p class="mt-1 mb-6 text-sm text-muted">{{ __('Leva menos de um minuto.') }}</p>

    <form wire:submit="register" class="space-y-4">
        <x-ts-input label="{{ __('Nome') }}" wire:model="name" autocomplete="name" />
        <x-ts-input label="{{ __('E-mail') }}" wire:model="email" type="email" autocomplete="email" inputmode="email" />
        <x-ts-password label="{{ __('Senha') }}" wire:model="password" autocomplete="new-password" hint="{{ __('Mínimo de 8 caracteres, com letras e números.') }}" />
        <x-ts-password label="{{ __('Confirme a senha') }}" wire:model="password_confirmation" autocomplete="new-password" />

        <x-ts-button submit text="{{ __('Criar conta') }}" loading="register" block lg />
    </form>

    <p class="mt-6 text-center text-sm">
        {{ __('Já tem conta?') }}
        <a href="{{ route('login') }}" wire:navigate class="font-semibold text-primary-500">{{ __('Entrar') }}</a>
    </p>
</div>
