<div class="space-y-5">
    <header class="safe-top flex items-center justify-between pt-4">
        <div>
            <p class="text-sm text-muted">{{ __('Olá,') }}</p>
            <h1 class="text-2xl font-bold">{{ $user->firstName() }} 👋</h1>
        </div>
        <a href="{{ route('profile.edit') }}" wire:navigate aria-label="{{ __('Perfil') }}">
            <x-app.avatar :name="$user->name" />
        </a>
    </header>

    @unless ($user->hasVerifiedEmail())
        <a href="{{ route('verification.notice') }}" wire:navigate class="tonal-warning flex items-center gap-3 rounded-card p-4 text-sm font-medium">
            <x-ts-icon name="envelope" class="size-5 shrink-0" />
            {{ __('Confirme seu e-mail para participar dos sorteios.') }}
        </a>
    @endunless

    <div class="grid grid-cols-3 gap-3">
        <x-app.stat icon="users" color="primary" :label="__('Meus grupos')" :value="$summary->ownedGroupsCount" />
        <x-app.stat icon="gift" color="success" :label="__('Participando')" :value="$summary->participatingGroupsCount" />
        <x-app.stat icon="calendar-days" color="warning" :label="__('Próximo evento')"
                    :value="$summary->nextEvent ? trans_choice('{0} Hoje|{1} 1 dia|[2,*] :count dias', $summary->nextEvent->daysUntilEvent(), ['count' => $summary->nextEvent->daysUntilEvent()]) : '—'" />
    </div>

    @foreach ($summary->drawnGroupsToSee as $group)
        <a href="{{ route('draw.mine', $group) }}" wire:navigate class="tonal-success flex items-center gap-3 rounded-card p-4">
            <x-ts-icon name="sparkles" class="size-6 shrink-0" />
            <span class="flex-1 text-sm font-medium">{{ __('Seu amigo secreto de :title já foi sorteado', ['title' => $group->title]) }}</span>
            <x-ts-icon name="chevron-right" class="size-5" />
        </a>
    @endforeach

    @foreach ($summary->pendingReadiness as $group)
        <a href="{{ route('wishlist.edit', $group) }}" wire:navigate class="tonal-warning flex items-center gap-3 rounded-card p-4">
            <x-ts-icon name="exclamation-triangle" class="size-6 shrink-0" />
            <span class="flex-1 text-sm font-medium">{{ __('Finalize sua lista e marque-se como pronto(a) em :title', ['title' => $group->title]) }}</span>
            <x-ts-icon name="chevron-right" class="size-5" />
        </a>
    @endforeach

    <section class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold">{{ __('Meus amigos secretos') }}</h2>
            @if ($summary->groups->isNotEmpty())
                <a href="{{ route('groups.index') }}" wire:navigate class="text-sm font-medium text-primary-500">{{ __('Ver todos') }}</a>
            @endif
        </div>

        @forelse ($summary->groups->take(5) as $group)
            <x-app.group-card :group="$group" :user="$user" wire:key="group-{{ $group->id }}" />
        @empty
            <x-app.empty-state :title="__('Nenhum amigo secreto ainda')" :description="__('Crie um grupo, convide a galera e deixe o sorteio com a gente.')">
                <x-ts-button href="{{ route('groups.create') }}" text="{{ __('Criar meu primeiro amigo secreto') }}" icon="plus" />
            </x-app.empty-state>
        @endforelse
    </section>
</div>
