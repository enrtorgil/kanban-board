<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') - {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('img/icons/favicon-kanbanBoard.png') }}" type="image/png">
    <script nonce="{{ Vite::cspNonce() }}">
        if (localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    </script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="flex min-h-screen items-center justify-center bg-neutral-100 px-5 text-neutral-800 antialiased dark:bg-neutral-950 dark:text-neutral-200">
    <div class="text-center">
        <p class="text-7xl font-black tracking-tight text-brand-200 dark:text-brand-900">@yield('code')</p>
        <h1 class="mt-4 text-xl font-bold text-neutral-900 dark:text-white">@yield('title')</h1>
        <p class="mx-auto mt-2 max-w-md text-sm text-neutral-500 dark:text-neutral-400">@yield('message')</p>
        <a href="{{ url('/') }}" class="mt-6 inline-block rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-500">
            {{ __('app.errors.go_back') }}
        </a>
    </div>
</body>
</html>
