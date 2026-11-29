<div class="app-card p-6 text-center">
    <p class="text-sm text-muted">{{ __('Você foi convidado(a) para o amigo secreto') }}</p>
    <h1 class="mt-1 text-2xl font-bold">{{ $group->title }}</h1>
    <p class="mt-1 text-sm">{{ __('Organizado por :name', ['name' => $group->owner->firstName()]) }}</p>
    <div class="mt-4 grid grid-cols-2 gap-3 text-left">
        <div class="rounded-lg bg-app-bg p-3">
            <p class="text-xs text-muted">{{ __('Data') }}</p>
            <p class="font-semibold text-heading">{{ $group->event_date->format('d/m/Y') }}</p>
        </div>
        <div class="rounded-lg bg-app-bg p-3">
            <p class="text-xs text-muted">{{ __('Presentes') }}</p>
            <p class="text-sm font-semibold text-heading">{{ $group->valueRange() }}</p>
        </div>
    </div>
</div>
