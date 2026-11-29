<div>
    <x-app.top-bar :title="__('Novo amigo secreto')" :back="route('home')" />

    <x-app.stepper :steps="$steps" :current="$step" />

    <div class="app-card p-5">
        @if ($step === 1)
            <h2 class="mb-4 text-lg font-semibold">{{ __('Dados do evento') }}</h2>
            @include('livewire.groups.partials.details-fields')
        @elseif ($step === 2)
            <h2 class="mb-4 text-lg font-semibold">{{ __('Valor do presente') }}</h2>
            @include('livewire.groups.partials.value-fields')
        @elseif ($step === 3)
            <h2 class="mb-1 text-lg font-semibold">{{ __('Convites') }}</h2>
            <p class="mb-4 text-sm text-muted">{{ __('Convide por e-mail agora ou compartilhe o link no WhatsApp depois de criar.') }}</p>
            <x-ts-textarea label="{{ __('E-mails (opcional)') }}" wire:model.live.debounce.400ms="emails" rows="4"
                           placeholder="{{ __('bia@email.com, caio@email.com') }}" hint="{{ __('Separe por vírgula, espaço ou uma linha por e-mail.') }}" />
            @if ($this->parsedEmails !== [])
                <div class="mt-3 flex flex-wrap gap-2" aria-live="polite">
                    @foreach ($this->parsedEmails as $email)
                        <span @class([
                            'rounded-full px-2.5 py-1 text-xs font-medium',
                            'tonal-danger' => in_array($email, $this->invalidEmails, true),
                            'tonal-primary' => ! in_array($email, $this->invalidEmails, true),
                        ]) @if (in_array($email, $this->invalidEmails, true)) data-invalid="true" @endif>{{ $email }}</span>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-muted">{{ trans_choice('{1} 1 convite|[2,*] :count convites', count($this->parsedEmails), ['count' => count($this->parsedEmails)]) }}</p>
            @endif
        @else
            <h2 class="mb-4 text-lg font-semibold">{{ __('Revisão') }}</h2>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Título') }}</dt><dd class="text-right font-medium text-heading">{{ $form->title }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Data') }}</dt><dd class="font-medium text-heading">{{ \Carbon\CarbonImmutable::parse($form->eventDate)->format('d/m/Y') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Presentes') }}</dt><dd class="font-medium text-heading">{{ \App\Support\Money::range(\App\Support\Money::toCents($form->minValue), \App\Support\Money::toCents($form->maxValue)) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Você participa') }}</dt><dd class="font-medium text-heading">{{ $form->ownerParticipates ? __('Sim') : __('Não') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">{{ __('Convites por e-mail') }}</dt><dd class="font-medium text-heading">{{ count($this->parsedEmails) }}</dd></div>
            </dl>
            <div class="tonal-success mt-4 flex items-start gap-2 rounded-lg p-3 text-sm">
                <x-app.whatsapp-icon class="mt-0.5 size-5 shrink-0" />
                <span>{{ __('Depois de criar, você também poderá compartilhar o link de convite no WhatsApp.') }}</span>
            </div>
        @endif
    </div>

    <div class="mt-4 grid grid-cols-2 gap-3">
        @if ($step > 1)
            <x-ts-button wire:click="back" text="{{ __('Voltar') }}" color="primary" outline block />
        @else
            <span></span>
        @endif

        @if ($step < 4)
            <x-ts-button wire:click="next" text="{{ __('Continuar') }}" loading="next" block />
        @else
            <x-ts-button wire:click="save" text="{{ __('Criar e enviar convites') }}" loading="save" block />
        @endif
    </div>
    @error('emails')
        <p class="mt-3 text-sm text-danger" role="alert">{{ $message }}</p>
    @enderror
</div>
