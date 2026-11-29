<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head', ['title' => $title ?? null])
</head>
<body class="min-h-dvh font-sans">
    <div class="mx-auto flex min-h-dvh w-full max-w-[640px] flex-col">
        <main class="flex-1 px-4 pt-2 pb-nav">
            {{ $slot }}
        </main>
    </div>

    @persist('bottom-nav')
        <x-app.bottom-nav />
    @endpersist

    <x-ts-toast />
    <x-ts-dialog />
    @livewireScripts
</body>
</html>
