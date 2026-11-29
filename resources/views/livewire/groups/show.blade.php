<div class="space-y-4">
    <x-app.top-bar :title="$group->title" :back="route('home')">
        <x-slot:actions>
            @if ($this->isOwner && $group->isOpen())
                <x-ts-dropdown icon="ellipsis-vertical" position="bottom-end">
                    <x-ts-dropdown.items icon="pencil-square" text="{{ __('Editar') }}" href="{{ route('groups.edit', $group) }}" navigate />
                    <x-ts-dropdown.items icon="x-circle" text="{{ __('Cancelar amigo secreto') }}" wire:click="$set('confirmingCancel', true)" separator />
                </x-ts-dropdown>
            @endif
        </x-slot:actions>
    </x-app.top-bar>

    {{-- Header --}}
    <section class="app-card p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="space-y-1.5 text-sm">
                <p class="flex items-center gap-2"><x-ts-icon name="calendar-days" class="size-5 text-primary-500" /> {{ $group->event_date->format('d/m/Y') }}</p>
                <p class="flex items-center gap-2"><x-ts-icon name="banknotes" class="size-5 text-primary-500" /> {{ $group->valueRange() }}</p>
                <p class="flex items-center gap-2"><x-ts-icon name="user" class="size-5 text-primary-500" /> {{ __('Organizado por :name', ['name' => $group->owner->name]) }}</p>
            </div>
            <x-app.status-badge :status="$group->status" />
        </div>
        @if ($group->description)
            <p class="mt-4 text-sm whitespace-pre-line">{{ $group->description }}</p>
        @endif
    </section>

    {{-- Drawn --}}
    @if ($group->isDrawn())
        <section class="app-card relative overflow-hidden p-5 text-center" @if ($justDrawn) x-data x-init="$el.querySelectorAll('[data-confetti]').forEach((c) => c.classList.remove('hidden'))" @endif>
            @if ($justDrawn)
                <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                    @foreach (range(1, 18) as $i)
                        <span data-confetti class="absolute top-0 hidden h-2 w-1.5 rounded-sm"
                              style="left: {{ ($i * 37) % 100 }}%; background: {{ ['#7367f0', '#28c76f', '#ff9f43', '#00bad1', '#ff4c51'][$i % 5] }}; animation: confetti-fall {{ 1.2 + ($i % 5) * 0.2 }}s ease-in {{ ($i % 6) * 0.1 }}s forwards;"></span>
                    @endforeach
                </div>
            @endif
            <span class="tonal-success mx-auto mb-3 inline-flex size-14 items-center justify-center rounded-full">
                <x-ts-icon name="lock-closed" class="size-7" />
            </span>
            <h2 class="text-lg font-semibold">{{ __('Sorteio realizado em :date', ['date' => $group->drawn_at?->format('d/m/Y \à\s H:i')]) }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('Ninguém, nem o organizador, pode ver os pares.') }}</p>
            @if ($this->participant)
                <x-ts-button href="{{ route('draw.mine', $group) }}" text="{{ __('Ver meu amigo secreto') }}" icon="gift" class="mt-4" block lg />
            @endif
        </section>

        @if ($this->isOwner)
            <x-app.card :title="__('Envio dos e-mails')" :subtitle="__('Só mostramos se cada pessoa recebeu o e-mail — nunca quem ela tirou.')">
                <ul class="divide-y divide-line">
                    @foreach ($this->deliveries as $delivery)
                        <li class="flex items-center gap-3 py-2.5" wire:key="delivery-{{ $delivery['ulid'] }}">
                            <x-app.avatar :name="$delivery['name']" size="sm" />
                            <span class="min-w-0 flex-1 truncate text-sm font-medium text-heading">{{ $delivery['name'] }}</span>
                            <x-app.status-badge :status="$delivery['status']" />
                            <x-ts-button wire:click="resendAssignment('{{ $delivery['ulid'] }}')" text="{{ __('Reenviar') }}" xs flat
                                         loading="resendAssignment('{{ $delivery['ulid'] }}')" />
                        </li>
                    @endforeach
                </ul>
            </x-app.card>
        @endif
    @endif

    @if ($group->isCancelled())
        <div class="tonal-secondary rounded-card p-4 text-sm font-medium">{{ __('Este amigo secreto foi cancelado.') }}</div>
    @endif

    {{-- My readiness (participant, open) --}}
    @if ($this->participant && $group->isOpen())
        @php($me = $this->participant)
        <section @class(['flex items-center gap-3 rounded-card p-4', 'tonal-success' => $me->isReady(), 'tonal-warning' => ! $me->isReady()])>
            <x-ts-icon :name="$me->isReady() ? 'check-circle' : 'clock'" class="size-6 shrink-0" />
            <div class="min-w-0 flex-1 text-sm">
                @if ($me->isReady())
                    <p class="font-semibold">{{ __('Você está pronto(a) para o sorteio') }}</p>
                    <p class="text-xs opacity-80">{{ __('Ainda dá para editar sua lista quando quiser.') }}</p>
                @elseif (! $me->hasWishlist())
                    <p class="font-semibold">{{ __('Adicione pelo menos um link à sua lista') }}</p>
                    <p class="text-xs opacity-80">{{ __('Depois marque que está pronto(a) para o sorteio.') }}</p>
                @else
                    <p class="font-semibold">{{ __('Você ainda não marcou que está pronto(a)') }}</p>
                    <p class="text-xs opacity-80">{{ __('O sorteio só acontece quando todos estiverem prontos.') }}</p>
                @endif
            </div>
            @if ($me->hasWishlist())
                <x-ts-button wire:click="toggleReady" loading="toggleReady" sm :outline="$me->isReady()"
                             :text="$me->isReady() ? __('Desmarcar') : __('Estou pronto(a)')" />
            @else
                <x-ts-button href="{{ route('wishlist.edit', $group) }}" sm :text="__('Adicionar links')" />
            @endif
        </section>
    @endif

    {{-- Readiness (owner, open) --}}
    @if ($this->readiness)
        @php($readiness = $this->readiness)
        <x-app.card :title="__('Prontidão do sorteio')">
            <ul>
                <x-app.checklist-item :done="$readiness->hasEnoughParticipants()"
                    :label="__('Pelo menos :min participantes (atual: :count)', ['min' => $readiness->minParticipants, 'count' => $readiness->participantsCount])" />
                <x-app.checklist-item :done="$readiness->notReady === []"
                    :label="__('Todos prontos para o sorteio (:done de :total)', ['done' => $readiness->readyCount(), 'total' => $readiness->participantsCount])">
                    @if ($readiness->notReady !== [])
                        <p class="text-xs text-muted">{{ __('Faltam: :names', ['names' => implode(', ', $readiness->notReady)]) }}</p>
                    @endif
                </x-app.checklist-item>
                <x-app.checklist-item :done="$readiness->unverifiedEmails === []"
                    :label="__('Todos os e-mails confirmados (:done de :total)', ['done' => $readiness->verifiedEmailsCount(), 'total' => $readiness->participantsCount])">
                    @if ($readiness->unverifiedEmails !== [])
                        <p class="text-xs text-muted">{{ __('Faltam: :names', ['names' => implode(', ', $readiness->unverifiedEmails)]) }}</p>
                    @endif
                </x-app.checklist-item>
                <x-app.checklist-item :done="$readiness->pendingInvitationsCount === 0" warning
                    :label="__('Convites pendentes: :count', ['count' => $readiness->pendingInvitationsCount])" />
            </ul>
            <x-ts-button wire:click="$set('confirmingDraw', true)" text="{{ __('Realizar sorteio') }}" icon="arrows-right-left"
                         class="mt-4" block lg :disabled="! $readiness->isReady()" />
        </x-app.card>
    @endif

    {{-- WhatsApp share (owner, open) --}}
    @if ($this->isOwner && $group->isOpen())
        <x-app.card :title="__('Convide pelo WhatsApp')" :subtitle="__('Um link único para o grupo inteiro.')">
            @if ($this->whatsAppUrl)
                @php($shareUrl = $group->shareUrl())
                <a href="{{ $this->whatsAppUrl }}" target="_blank" rel="noopener"
                   class="flex w-full items-center justify-center gap-2 rounded-md bg-whatsapp px-4 py-3 font-semibold text-white transition hover:bg-whatsapp-dark active:scale-[0.99]">
                    <x-app.whatsapp-icon class="size-5" />
                    {{ __('Compartilhar no WhatsApp') }}
                </a>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <div x-data="nativeShare({ title: @js($group->title), text: @js(__('Entre no amigo secreto :title', ['title' => $group->title])), url: @js($shareUrl) })" x-show="supported" x-cloak>
                        <x-ts-button x-on:click="share" text="{{ __('Compartilhar…') }}" icon="share" outline block />
                    </div>
                    <div x-data="copyText(@js($shareUrl), @js(__('Link copiado')))">
                        <x-ts-button x-on:click="copy" text="{{ __('Copiar link') }}" icon="clipboard-document" outline block />
                    </div>
                </div>
                <input type="text" readonly value="{{ $shareUrl }}" aria-label="{{ __('Link de convite') }}"
                       class="mt-3 w-full truncate rounded-md border-line bg-app-bg text-xs text-muted" />
                <div class="mt-3 flex justify-between text-sm">
                    <button type="button" wire:click="$set('confirmingRegenerate', true)" class="font-medium text-primary-500">{{ __('Gerar novo link') }}</button>
                    <button type="button" wire:click="toggleShareLink" class="font-medium text-muted">{{ __('Desativar link') }}</button>
                </div>
            @else
                <p class="mb-3 text-sm">{{ __('Link desativado') }}</p>
                <x-ts-button wire:click="toggleShareLink" text="{{ __('Ativar link') }}" loading="toggleShareLink" outline block />
            @endif
        </x-app.card>
    @endif

    {{-- Shortcuts --}}
    <section class="app-card divide-y divide-line px-4">
        <x-app.link-row :href="route('groups.participants', $group)" icon="users" :label="__('Participantes')"
                        :hint="trans_choice('{0} Nenhum ainda|{1} 1 participante|[2,*] :count participantes', $group->participants()->count(), ['count' => $group->participants()->count()])" />
        @if ($this->participant && ! $group->isCancelled())
            <x-app.link-row :href="route('wishlist.edit', $group)" icon="heart" :label="__('Minha lista de desejos')"
                            :hint="__(':count/5 links', ['count' => $this->participant->wishlist_items_count])" />
        @endif
    </section>

    @if ($this->participant && ! $this->isOwner && $group->isOpen())
        <button type="button" wire:click="$set('confirmingLeave', true)" class="w-full py-2 text-sm font-medium text-danger">{{ __('Sair do grupo') }}</button>
    @endif

    {{-- Bottom sheets --}}
    @if ($this->isOwner && $group->isOpen())
        <x-ts-slide wire="confirmingDraw" id="confirm-draw" bottom :title="__('Realizar sorteio?')">
            <ul class="space-y-2 text-sm">
                <li>• {{ __('O sorteio não pode ser desfeito.') }}</li>
                <li>• {{ __('Cada participante receberá um e-mail com seu amigo secreto.') }}</li>
                <li>• {{ __('Nem você, como organizador, verá quem tirou quem.') }}</li>
                @if (($this->readiness?->pendingInvitationsCount ?? 0) > 0)
                    <li class="font-medium text-warning">• {{ trans_choice('{1} 1 convite pendente será cancelado.|[2,*] :count convites pendentes serão cancelados.', $this->readiness->pendingInvitationsCount, ['count' => $this->readiness->pendingInvitationsCount]) }}</li>
                @endif
            </ul>
            <x-slot:footer unwrapped>
                <div class="grid grid-cols-2 gap-2">
                    <x-ts-button wire:click="$set('confirmingDraw', false)" text="{{ __('Cancelar') }}" outline block />
                    <x-ts-button wire:click="draw" text="{{ __('Sortear agora') }}" loading="draw" wire:loading.attr="disabled" block />
                </div>
            </x-slot:footer>
        </x-ts-slide>

        <x-ts-slide wire="confirmingCancel" id="confirm-cancel" bottom :title="__('Cancelar amigo secreto?')">
            <p class="text-sm">{{ __('O grupo ficará somente leitura e os convites pendentes serão revogados. Isso não pode ser desfeito.') }}</p>
            <x-slot:footer unwrapped>
                <div class="grid grid-cols-2 gap-2">
                    <x-ts-button wire:click="$set('confirmingCancel', false)" text="{{ __('Voltar') }}" outline block />
                    <x-ts-button wire:click="cancel" text="{{ __('Cancelar grupo') }}" color="red" loading="cancel" block />
                </div>
            </x-slot:footer>
        </x-ts-slide>

        <x-ts-slide wire="confirmingRegenerate" id="confirm-regenerate" bottom :title="__('Gerar novo link?')">
            <p class="text-sm">{{ __('Quem ainda não entrou pelo link antigo não conseguirá mais usá-lo.') }}</p>
            <x-slot:footer unwrapped>
                <div class="grid grid-cols-2 gap-2">
                    <x-ts-button wire:click="$set('confirmingRegenerate', false)" text="{{ __('Voltar') }}" outline block />
                    <x-ts-button wire:click="regenerateShareLink" text="{{ __('Gerar novo link') }}" loading="regenerateShareLink" block />
                </div>
            </x-slot:footer>
        </x-ts-slide>
    @endif

    @if ($this->participant && ! $this->isOwner && $group->isOpen())
        <x-ts-slide wire="confirmingLeave" id="confirm-leave" bottom :title="__('Sair do grupo?')">
            <p class="text-sm">{{ __('Sua lista de desejos neste grupo será apagada.') }}</p>
            <x-slot:footer unwrapped>
                <div class="grid grid-cols-2 gap-2">
                    <x-ts-button wire:click="$set('confirmingLeave', false)" text="{{ __('Voltar') }}" outline block />
                    <x-ts-button wire:click="leave" text="{{ __('Sair') }}" color="red" loading="leave" block />
                </div>
            </x-slot:footer>
        </x-ts-slide>
    @endif
</div>
