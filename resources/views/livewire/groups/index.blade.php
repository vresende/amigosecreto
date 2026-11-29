<div>
    <x-app.top-bar :title="__('Meus amigos secretos')" :back="route('home')" />

    <div class="-mx-4 mb-4 flex gap-2 overflow-x-auto px-4 pb-1" role="tablist">
        @foreach ($filters as $value => $label)
            <button type="button" wire:click="$set('status', '{{ $value }}')" role="tab" aria-selected="{{ $status === $value ? 'true' : 'false' }}"
                    @class([
                        'shrink-0 rounded-full px-4 py-2 text-sm font-medium',
                        'bg-primary-500 text-white shadow-primary' => $status === $value,
                        'bg-surface text-body' => $status !== $value,
                    ])>{{ $label }}</button>
        @endforeach
    </div>

    <div class="space-y-3" wire:loading.class="opacity-60">
        @forelse ($groups as $group)
            <x-app.group-card :group="$group" :user="$user" wire:key="group-{{ $group->id }}" />
        @empty
            <x-app.empty-state :title="__('Nenhum amigo secreto encontrado')" />
        @endforelse
    </div>
</div>
