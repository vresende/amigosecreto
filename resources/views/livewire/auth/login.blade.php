<div class="app-card p-6">
    <h1 class="text-xl font-semibold">{{ __('Bem-vindo(a) de volta! 👋') }}</h1>
    <p class="mt-1 mb-6 text-sm text-muted">{{ __('Entre para organizar e acompanhar seus amigos secretos.') }}</p>

    <form wire:submit="login" class="space-y-4">
        <x-ts-input label="{{ __('E-mail') }}" wire:model="email" type="email" autocomplete="email" inputmode="email" autofocus />
        <x-ts-password label="{{ __('Senha') }}" wire:model="password" autocomplete="current-password" />

        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2">
                <input type="checkbox" wire:model="remember" class="rounded border-line text-primary-500 focus:ring-primary-500">
                {{ __('Manter conectado') }}
            </label>
            <a href="{{ route('password.request') }}" wire:navigate class="font-medium text-primary-500">{{ __('Esqueci a senha') }}</a>
        </div>

        <x-ts-button submit text="{{ __('Entrar') }}" loading="login" block lg />
    </form>

    <p class="mt-6 text-center text-sm">
        {{ __('Novo por aqui?') }}
        <a href="{{ route('register') }}" wire:navigate class="font-semibold text-primary-500">{{ __('Criar conta') }}</a>
    </p>
</div>
