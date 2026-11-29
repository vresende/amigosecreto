<div class="app-card p-6 text-center">
    <span class="tonal-primary mx-auto mb-4 inline-flex size-14 items-center justify-center rounded-full">
        <x-ts-icon name="envelope" class="size-7" />
    </span>
    <h1 class="text-xl font-semibold">{{ __('Confirme seu e-mail') }}</h1>
    <p class="mt-2 text-sm">{{ __('Enviamos um link de confirmação para :email. Toque nele para liberar a criação de amigos secretos.', ['email' => $email]) }}</p>

    <div class="mt-6 space-y-3">
        <x-ts-button wire:click="resend" text="{{ __('Reenviar e-mail') }}" loading="resend" block />
        <a href="{{ route('home') }}" wire:navigate class="block text-sm font-medium text-primary-500">{{ __('Ir para o início') }}</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm text-muted underline">{{ __('Sair') }}</button>
        </form>
    </div>
</div>
