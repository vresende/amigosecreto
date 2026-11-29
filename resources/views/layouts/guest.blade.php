<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head', ['title' => $title ?? null, 'noindex' => true])
</head>
<body class="min-h-dvh font-sans">
    <div class="safe-top mx-auto flex min-h-dvh w-full max-w-[480px] flex-col px-4 py-8">
        <a href="{{ url('/') }}" class="mb-6 flex flex-col items-center gap-3" wire:navigate>
            <x-app.brand-mark />
            <span class="text-xl font-bold text-heading">{{ config('app.name') }}</span>
        </a>

        <main class="flex-1">
            {{ $slot }}
        </main>
    </div>

    <x-ts-toast />
    @livewireScripts
</body>
</html>
