<div class="app-card p-6">
    <h1 class="text-xl font-semibold">{{ __('Esqueceu a senha? 🔒') }}</h1>

    @if ($sent)
        <p class="mt-3 text-sm" role="status">{{ __('Se houver uma conta com este e-mail, você receberá um link para redefinir a senha.') }}</p>
    @else
        <p class="mt-1 mb-6 text-sm text-muted">{{ __('Informe seu e-mail e enviaremos um link para criar uma nova senha.') }}</p>

        <form wire:submit="send" class="space-y-4">
            <x-ts-input label="{{ __('E-mail') }}" wire:model="email" type="email" autocomplete="email" inputmode="email" />
            <x-ts-button submit text="{{ __('Enviar link') }}" loading="send" block lg />
        </form>
    @endif

    <p class="mt-6 text-center text-sm">
        <a href="{{ route('login') }}" wire:navigate class="font-semibold text-primary-500">{{ __('Voltar para o login') }}</a>
    </p>
</div>
