<x-mail::message>
# {{ __('Você foi convidado(a)! 🎁') }}

{{ __(':name convidou você para o amigo secreto **:title**.', ['name' => $inviter->name, 'title' => $group->title]) }}

- **{{ __('Data') }}:** {{ $group->event_date->format('d/m/Y') }}
- **{{ __('Presentes') }}:** {{ $group->valueRange() }}

@if ($group->description)
> {{ $group->description }}
@endif

<x-mail::button :url="$url">
{{ __('Aceitar convite') }}
</x-mail::button>

{{ __('Se você não esperava este convite, ignore este e-mail.') }}
</x-mail::message>
