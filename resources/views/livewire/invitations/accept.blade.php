<div class="space-y-4">
    @if ($this->state === 'invalid')
        <x-app.empty-state icon="exclamation-triangle" :title="__('Este convite não é mais válido.')" :description="__('Peça um novo convite a quem organizou o amigo secreto.')">
            <x-ts-button href="{{ url('/') }}" text="{{ __('Ir para o início') }}" />
        </x-app.empty-state>
    @else
        @php($group = $this->invitation->group)
        @include('livewire.partials.group-invite-card', ['group' => $group])

        <div class="app-card p-6">
            @switch($this->state)
                @case('register')
                    <h2 class="mb-1 text-lg font-semibold">{{ __('Crie seu acesso') }}</h2>
                    <p class="mb-5 text-sm text-muted">{{ __('Escolha uma senha para entrar no app.') }}</p>
                    <form wire:submit="register" class="space-y-4">
                        <x-ts-input label="{{ __('E-mail') }}" value="{{ $this->invitation->email }}" readonly />
                        <x-ts-input label="{{ __('Nome') }}" wire:model="name" autocomplete="name" />
                        <x-ts-password label="{{ __('Senha') }}" wire:model="password" autocomplete="new-password" hint="{{ __('Mínimo de 8 caracteres, com letras e números.') }}" />
                        <x-ts-password label="{{ __('Confirme a senha') }}" wire:model="password_confirmation" autocomplete="new-password" />
                        <x-ts-button submit text="{{ __('Criar conta e participar') }}" loading="register" block lg />
                    </form>
                    @break

                @case('login')
                    <p class="mb-4 text-sm">{{ __('Você já tem uma conta com :email.', ['email' => $this->invitation->email]) }}</p>
                    <x-ts-button href="{{ route('login', ['email' => $this->invitation->email]) }}" text="{{ __('Entrar para aceitar') }}" block lg />
                    @break

                @case('accept')
                    <x-ts-button wire:click="accept" text="{{ __('Participar') }}" loading="accept" block lg />
                    @break

                @case('mismatch')
                    <p class="mb-4 text-sm">{{ __('Este convite foi enviado para :email. Saia e entre com a conta correta.', ['email' => $this->invitation->email]) }}</p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-ts-button submit text="{{ __('Sair') }}" color="red" outline block />
                    </form>
                    @break
            @endswitch
        </div>
    @endif
</div>
