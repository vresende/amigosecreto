@props(['group', 'user'])
<a href="{{ route('groups.show', $group) }}" wire:navigate class="app-card block p-4 transition active:scale-[0.99]">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h3 class="truncate font-semibold">{{ $group->title }}</h3>
            <p class="mt-0.5 flex items-center gap-1 text-sm text-muted">
                <x-ts-icon name="calendar-days" class="size-4" />
                {{ $group->event_date->format('d/m/Y') }}
            </p>
        </div>
        <x-app.status-badge :status="$group->status" />
    </div>
    <div class="mt-3 flex items-center justify-between">
        <div class="flex -space-x-1">
            @foreach ($group->participants->take(4) as $participant)
                <x-app.avatar :name="$participant->user->name" size="sm" class="ring-2 ring-surface" />
            @endforeach
            @if ($group->participants->count() > 4)
                <span class="tonal-secondary inline-flex size-8 items-center justify-center rounded-full text-xs font-semibold ring-2 ring-surface">+{{ $group->participants->count() - 4 }}</span>
            @endif
        </div>
        @if ($group->isOwnedBy($user))
            <span class="tonal-info rounded-full px-2 py-0.5 text-xs font-semibold">{{ __('Organizador') }}</span>
        @endif
    </div>
</a>
