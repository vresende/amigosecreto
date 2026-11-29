<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head', ['title' => trim($__env->yieldContent('title')), 'noindex' => true])
</head>
<body class="min-h-dvh font-sans">
    <main class="mx-auto flex min-h-dvh w-full max-w-[480px] flex-col items-center justify-center gap-4 px-4 text-center">
        <x-app.brand-mark />
        <p class="text-5xl font-bold text-primary-500">@yield('code')</p>
        <h1 class="text-xl font-semibold">@yield('title')</h1>
        <p class="text-sm">@yield('message')</p>
        <a href="{{ url('/') }}" class="mt-2 rounded-md bg-primary-500 px-5 py-3 font-semibold text-white shadow-primary">{{ __('Ir para o início') }}</a>
    </main>
</body>
</html>
