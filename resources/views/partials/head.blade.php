<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@hasSection('title')@yield('title') - @endif{{ config('app.name') }}</title>
<link rel="icon" href="{{ \App\Support\BrandPalette::faviconDataUri() }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('img/icons/favicon-kanbanBoard.png') }}" type="image/png">
<link rel="apple-touch-icon" href="{{ asset('img/icons/favicon-kanbanBoard.png') }}">
<script nonce="{{ Vite::cspNonce() }}">
    if (localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark');
    }
    if (localStorage.getItem('sidebar') === 'mini') {
        document.documentElement.classList.add('sidebar-mini');
    }
</script>
<link rel="preload" href="{{ asset('fonts/figtree-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
<link rel="stylesheet" href="{{ asset('css/custom.css') }}?v={{ filemtime(public_path('css/custom.css')) }}">
<style nonce="{{ Vite::cspNonce() }}">{!! \App\Support\BrandPalette::css() !!}</style>
@unless ($cssOnly ?? false)
    <script defer src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
@endunless
