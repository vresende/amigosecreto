<div class="space-y-4">
    <x-app.top-bar :title="__('Participantes')" :back="route('groups.show', $group)" />

    <x-app.card :title="trans_choice('{0} Nenhum participante|{1} 1 participante|[2,*] :count participantes', $this->participants->count(), ['count' => $this->participants->count()])">
        <ul class="divide-y divide-line">
            @foreach ($this->participants as $participant)
                <li class="flex items-center gap-3 py-3" wire:key="participant-{{ $participant->ulid }}">
                    <x-app.avatar :name="$participant->user->name" />
                    <div class="min-w-0 flex-1">
                        <p class="flex items-center gap-2 truncate font-medium text-heading">
                            {{ $participant->user->name }}
                            @if ($participant->user_id === $group->owner_id)
                                <span class="tonal-info rounded-full px-2 py-0.5 text-[11px] font-semibold">{{ __('Organizador') }}</span>
                            @endif
                        </p>
                        @if ($this->isOwner)
                            <p class="truncate text-xs text-muted">{{ $participant->user->email }}</p>
                        @endif
                        <div class="mt-1 flex flex-wrap gap-1.5 text-[11px] font-semibold">
                            @if ($participant->isReady())
                                <span class="tonal-success rounded-full px-2 py-0.5">{{ __('Pronto(a)') }}</span>
                            @else
                                <span class="tonal-warning rounded-full px-2 py-0.5">{{ __('Não está pronto(a)') }}</span>
                            @endif
                            <span class="tonal-secondary rounded-full px-2 py-0.5">{{ trans_choice('{0} Sem links|{1} 1 link|[2,*] :count links', $participant->wishlist_items_count ?? 0, ['count' => $participant->wishlist_items_count ?? 0]) }}</span>
                            @unless ($participant->user->hasVerifiedEmail())
                                <span class="tonal-warning rounded-full px-2 py-0.5">{{ __('E-mail não confirmado') }}</span>
                            @endunless
                        </div>
                    </div>
                    @if ($this->isOwner && $group->isOpen() && $participant->user_id !== $group->owner_id)
                        <div class="flex flex-col items-end gap-1">
                            @unless ($participant->user->hasVerifiedEmail())
                                <button type="button" wire:click="resendVerification('{{ $participant->ulid }}')" class="text-xs font-medium text-primary-500">{{ __('Reenviar confirmação') }}</button>
                            @endunless
                            <button type="button" wire:click="confirmRemove('{{ $participant->ulid }}')" class="text-xs font-medium text-danger">{{ __('Remover') }}</button>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </x-app.card>

    @if ($this->isOwner && $group->isOpen())
        <x-app.card :title="__('Convites pendentes')">
            <x-slot:actions>
                <x-ts-button wire:click="$set('inviting', true)" text="{{ __('Convidar') }}" icon="plus" sm />
            </x-slot:actions>
            @forelse ($this->pendingInvitations as $invitation)
                <div class="flex items-center gap-3 border-t border-line py-3 first:border-t-0" wire:key="invitation-{{ $invitation->ulid }}">
                    <span class="tonal-warning inline-flex size-10 items-center justify-center rounded-full"><x-ts-icon name="envelope" class="size-5" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-heading">{{ $invitation->email }}</p>
                        <p class="text-xs text-muted">{{ __('Enviado :time', ['time' => $invitation->last_sent_at->diffForHumans()]) }}</p>
                    </div>
                    <div class="flex flex-col items-end gap-1">
                        @if ($invitation->canBeResent())
                            <button type="button" wire:click="resend('{{ $invitation->ulid }}')" class="text-xs font-medium text-primary-500">{{ __('Reenviar') }}</button>
                        @else
                            <span class="text-xs text-muted">{{ __('Disponível em :minutes min', ['minutes' => max(1, (int) ceil(now()->diffInSeconds($invitation->resendAvailableAt()) / 60))]) }}</span>
                        @endif
                        <button type="button" wire:click="revoke('{{ $invitation->ulid }}')" class="text-xs font-medium text-danger">{{ __('Revogar') }}</button>
                    </div>
                </div>
            @empty
                <p class="text-sm text-muted">{{ __('Nenhum convite pendente.') }}</p>
            @endforelse
        </x-app.card>

        <x-ts-slide wire="inviting" id="invite-more" bottom :title="__('Convidar mais pessoas')">
            <x-ts-textarea label="{{ __('E-mails') }}" wire:model="emails" rows="4" placeholder="{{ __('bia@email.com, caio@email.com') }}"
                           hint="{{ __('Separe por vírgula, espaço ou uma linha por e-mail.') }}" />
            <x-slot:footer unwrapped>
                <x-ts-button wire:click="invite" text="{{ __('Enviar convites') }}" loading="invite" block />
            </x-slot:footer>
        </x-ts-slide>

        <x-ts-slide wire="confirmingRemove" id="confirm-remove" bottom :title="__('Remover participante?')">
            <p class="text-sm">{{ __('A lista de desejos desta pessoa neste grupo será apagada.') }}</p>
            <x-slot:footer unwrapped>
                <div class="grid grid-cols-2 gap-2">
                    <x-ts-button wire:click="$set('confirmingRemove', false)" text="{{ __('Voltar') }}" outline block />
                    <x-ts-button wire:click="remove" text="{{ __('Remover') }}" color="red" loading="remove" block />
                </div>
            </x-slot:footer>
        </x-ts-slide>
    @endif
</div>
