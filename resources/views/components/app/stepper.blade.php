@props(['steps', 'current'])
<ol class="mb-5 flex items-center gap-2" aria-label="{{ __('Etapas') }}">
    @foreach ($steps as $index => $label)
        @php($number = $index + 1)
        <li class="flex flex-1 flex-col gap-1.5" @if ($number === $current) aria-current="step" @endif>
            <span @class([
                'h-1.5 rounded-full',
                'bg-primary-500' => $number <= $current,
                'bg-line' => $number > $current,
            ])></span>
            <span @class([
                'text-xs font-medium',
                'text-primary-500' => $number === $current,
                'text-muted' => $number !== $current,
            ])>{{ $label }}</span>
        </li>
    @endforeach
</ol>
