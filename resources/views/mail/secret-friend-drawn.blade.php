<x-mail::message>
# {{ __('Olá, :name!', ['name' => $giver->firstName()]) }}

{{ __('O sorteio do amigo secreto **:title** foi realizado.', ['title' => $group->title]) }}

<x-mail::panel>
{{ __('Você tirou:') }} **{{ $receiver->name }}** ({{ $receiver->email }})
</x-mail::panel>

- **{{ __('Data') }}:** {{ $group->event_date->format('d/m/Y') }}
- **{{ __('Presente') }}:** {{ $group->valueRange() }}

## {{ __('Lista de desejos de :name', ['name' => $receiver->firstName()]) }}

@foreach ($items as $item)
{{ $loop->iteration }}. [{{ $item->displayLabel() }}]({{ $item->url }})
@endforeach

<x-mail::button :url="$url">
{{ __('Ver no app') }}
</x-mail::button>

{{ __('Guarde segredo! 🤫 Nem o organizador sabe quem você tirou.') }}
</x-mail::message>
