<div class="space-y-4" x-data="{ tab: 'register' }">
    @if ($this->state === 'invalid')
        <x-app.empty-state icon="exclamation-triangle" :title="__('Este link de convite não está mais ativo.')" :description="__('Peça um novo link a quem organizou.')">
            <x-ts-button href="{{ url('/') }}" text="{{ __('Ir para o início') }}" />
        </x-app.empty-state>
    @else
        @include('livewire.partials.group-invite-card', ['group' => $this->group])

        <div class="app-card p-6">
            @switch($this->state)
                @case('full')
                    <p class="text-sm">{{ __('Este amigo secreto atingiu o limite de participantes.') }}</p>
                    @break

                @case('member')
                    <p class="mb-4 text-sm">{{ __('Você já participa deste amigo secreto.') }}</p>
                    <x-ts-button href="{{ route('groups.show', $this->group) }}" text="{{ __('Abrir grupo') }}" block lg />
                    @break

                @case('join')
                    <x-ts-button wire:click="join" text="{{ __('Participar') }}" loading="join" block lg />
                    @break

                @case('guest')
                    <div class="mb-5 grid grid-cols-2 rounded-lg bg-app-bg p-1 text-sm font-medium" role="tablist">
                        <button type="button" role="tab" x-on:click="tab = 'register'" :aria-selected="tab === 'register'"
                                :class="tab === 'register' ? 'bg-surface text-primary-500 shadow-sm' : 'text-muted'"
                                class="rounded-md py-2">{{ __('Criar conta') }}</button>
                        <button type="button" role="tab" x-on:click="tab = 'login'" :aria-selected="tab === 'login'"
                                :class="tab === 'login' ? 'bg-surface text-primary-500 shadow-sm' : 'text-muted'"
                                class="rounded-md py-2">{{ __('Já tenho conta') }}</button>
                    </div>

                    <form wire:submit="register" class="space-y-4" x-show="tab === 'register'">
                        <x-ts-input label="{{ __('Nome') }}" wire:model="name" autocomplete="name" />
                        <x-ts-input label="{{ __('E-mail') }}" wire:model="email" type="email" autocomplete="email" inputmode="email" />
                        <x-ts-password label="{{ __('Senha') }}" wire:model="password" autocomplete="new-password" hint="{{ __('Mínimo de 8 caracteres, com letras e números.') }}" />
                        <x-ts-password label="{{ __('Confirme a senha') }}" wire:model="password_confirmation" autocomplete="new-password" />
                        <x-ts-button submit text="{{ __('Criar conta e participar') }}" loading="register" block lg />
                    </form>

                    <div x-show="tab === 'login'" x-cloak>
                        <p class="mb-4 text-sm">{{ __('Entre com sua conta e você volta direto para este convite.') }}</p>
                        <x-ts-button href="{{ route('login') }}" text="{{ __('Entrar para participar') }}" block lg />
                    </div>
                    @break
            @endswitch
        </div>
    @endif
</div>
