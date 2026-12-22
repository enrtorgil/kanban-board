<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>

<body class="flex min-h-dvh flex-col bg-brand-100 text-neutral-800 antialiased dark:bg-neutral-950 dark:text-neutral-100">

@include('partials.demo-banner')

<div class="fixed inset-0 hidden lg:block" aria-hidden="true">
    <div class="absolute inset-y-0 left-0 w-1/2 bg-brand-100 dark:bg-neutral-950"></div>
    <div class="absolute inset-y-0 right-0 w-1/2 bg-brand-500 dark:bg-brand-950"></div>
</div>

<div class="relative flex flex-1 items-center justify-center p-4 sm:p-6 lg:p-10">
    <div class="w-full max-w-5xl overflow-hidden rounded-2xl bg-white shadow-2xl shadow-brand-950/30 ring-1 ring-black/5 dark:bg-neutral-900 dark:ring-white/10">

        <div class="flex items-center justify-between gap-3 border-b border-neutral-100 px-4 py-4 dark:border-white/5 sm:px-8">
            <a href="{{ route('login') }}">@include('partials.logo')</a>
            <div class="flex items-center gap-2">
                @include('partials.theme-toggle')
                @include('partials.lang-dropdown')
            </div>
        </div>

        <div class="grid lg:grid-cols-2">
            <div class="hidden flex-col justify-center gap-8 bg-brand-50 px-10 py-14 dark:bg-brand-950/30 lg:flex">
                <h1 class="text-3xl font-bold leading-tight tracking-tight text-neutral-900 dark:text-white xl:text-4xl">
                    {{ __('app.auth.tagline') }}<br>
                    <span class="text-brand-600 dark:text-brand-400">{{ __('app.auth.tagline_accent') }}</span>
                </h1>

                <svg viewBox="0 0 420 220" fill="none" class="login-art w-full max-w-md self-center" aria-hidden="true">
                    <rect class="art-floor" x="10" y="206" width="400" height="6" rx="3" fill="var(--color-brand-200)"/>
                    @foreach ([[20, [[34, 64, '400'], [108, 48, '200']]], [150, [[34, 80, '500'], [124, 40, '300'], [174, 18, '200']]], [280, [[34, 56, '600']]]] as [$x, $cards])
                        <g class="art-column">
                            <rect class="art-col" x="{{ $x }}" y="10" width="120" height="186" rx="12" fill="var(--color-brand-100)"/>
                            <rect x="{{ $x + 14 }}" y="20" width="44" height="7" rx="3.5" fill="var(--color-brand-300)"/>
                            @foreach ($cards as [$y, $h, $tone])
                                <g class="art-card">
                                    <rect x="{{ $x + 10 }}" y="{{ $y }}" width="100" height="{{ $h }}" rx="8" fill="#ffffff"/>
                                    <rect x="{{ $x + 20 }}" y="{{ $y + 10 }}" width="{{ $h > 30 ? 56 : 40 }}" height="6" rx="3" fill="var(--color-brand-{{ $tone }})"/>
                                    @if ($h > 40)
                                        <rect class="art-line" x="{{ $x + 20 }}" y="{{ $y + 22 }}" width="70" height="5" rx="2.5" fill="var(--color-brand-100)"/>
                                        <circle cx="{{ $x + 96 }}" cy="{{ $y + $h - 12 }}" r="6" fill="var(--color-brand-{{ $tone }})"/>
                                    @endif
                                </g>
                            @endforeach
                        </g>
                    @endforeach
                </svg>

                <ul class="space-y-2.5 text-sm text-neutral-600 dark:text-neutral-400">
                    @foreach (['bullet_board', 'bullet_guest', 'bullet_json'] as $bullet)
                        <li class="flex items-center gap-2.5">
                            @include('partials.icon', ['name' => 'checklist', 'class' => 'size-5 text-brand-600 dark:text-brand-400'])
                            {{ __('app.auth.'.$bullet) }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="flex flex-col px-5 py-8 sm:px-10 sm:py-10">
                @yield('form')
            </div>
        </div>
    </div>
</div>

@include('partials.toast')
</body>
</html>
