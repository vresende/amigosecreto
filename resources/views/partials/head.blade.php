<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#7367f0">
<meta name="app-base" content="{{ rtrim(url('/'), '/') }}/">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">
@isset($noindex)
    <meta name="robots" content="noindex, nofollow">
@endisset
<title>{{ filled($title ?? null) ? $title.' · '.config('app.name') : config('app.name') }}</title>
<meta property="og:title" content="{{ config('app.name') }}">
<meta property="og:description" content="{{ __('Você foi convidado(a) para um amigo secreto.') }}">
<meta property="og:image" content="{{ asset('icons/icon-512.png') }}">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<link rel="icon" href="{{ asset('icons/icon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
<script>
    (() => {
        let theme = 'system';
        try { theme = localStorage.getItem('amigo-secreto:theme') ?? 'system'; } catch (e) {}
        const dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', dark);
    })();
</script>
{{ \App\Support\TallStackUiAssets::tags() }}
@livewireStyles
@vite(['resources/css/app.css', 'resources/js/app.js'])
