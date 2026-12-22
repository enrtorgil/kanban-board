<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
    @stack('head')
</head>

@php($user = auth()->user())
@php($navSections = \App\Support\Navigation::forUser($user))
@php($alerts = \App\Support\Alerts::for($user))
@php($menuItem = \App\Support\Ui::MENU_ITEM)

<body class="min-h-screen bg-neutral-100 text-neutral-800 antialiased dark:bg-neutral-950 dark:text-neutral-200">

@include('partials.demo-banner')

<div id="sidebar-backdrop" class="fixed inset-0 z-40 hidden bg-black/40 backdrop-blur-sm dark:bg-black/60 lg:hidden"></div>

<aside id="sidebar"
       class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-neutral-200 bg-white transition-transform duration-200 dark:border-white/5 dark:bg-neutral-950 lg:translate-x-0">

    <div class="sidebar-head flex h-16 shrink-0 items-center justify-between px-5">
        <a href="{{ route('dashboard') }}" class="sidebar-logo focus:outline-none">@include('partials.logo')</a>
        <button type="button" data-sidebar-mini aria-label="{{ __('app.nav.fold') }}" title="{{ __('app.nav.fold') }}"
                class="hidden rounded-lg p-1.5 text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-white/5 dark:hover:text-white lg:inline-grid">
            @include('partials.icon', ['name' => 'm18.75 19.5-7.5-7.5 7.5-7.5m-6 15L5.25 12l7.5-7.5', 'class' => 'sidebar-mini-icon size-4.5 transition-transform duration-200', 'stroke' => 2])
        </button>
        <button type="button" data-sidebar-toggle aria-label="{{ __('app.nav.close_menu') }}"
                class="rounded-lg p-1.5 text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-white/5 dark:hover:text-white lg:hidden">
            @include('partials.icon', ['name' => 'x', 'class' => 'size-5'])
        </button>
    </div>

    <div class="sidebar-search px-4 pb-2 pt-1">
        <label class="relative block">
            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-500 dark:text-neutral-400">
                @include('partials.icon', ['name' => 'search'])
            </span>
            <input type="search" data-nav-filter placeholder="{{ __('app.nav.search') }}"
                   class="w-full rounded-lg border border-neutral-200 bg-neutral-50 py-2 pl-9 pr-3 text-sm text-neutral-700 placeholder:text-neutral-400 focus:border-brand-400/60 focus:outline-none focus:ring-2 focus:ring-brand-500/25 dark:border-white/10 dark:bg-white/5 dark:text-neutral-200 dark:placeholder:text-neutral-500">
        </label>
    </div>

    <nav data-nav data-save-url="{{ route('nav-order.update') }}" data-reset-url="{{ route('nav-order.destroy') }}"
         data-saved-text="{{ __('app.nav.reorder_saved') }}" data-error-text="{{ __('app.nav.reorder_failed') }}"
         class="flex-1 space-y-6 overflow-y-auto px-4 py-4">
        @foreach ($navSections as $section)
            <div data-nav-section="{{ $section['key'] }}">
                @if ($section['label'] !== '')
                    <p class="nav-heading px-2 pb-2 text-[11px] font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">{{ $section['label'] }}</p>
                @endif
                @foreach ($section['items'] as $item)
                    <a href="{{ route($item['route']) }}" data-nav-item="{{ $item['key'] }}" data-nav-name="{{ Str::lower(trim($item['label'].' '.$section['label'])) }}" title="{{ $item['label'] }}"
                       class="nav-row flex items-center gap-3 rounded-lg px-2.5 py-2 text-sm font-medium transition {{ request()->routeIs($item['match'])
                            ? 'bg-brand-500/10 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300'
                            : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                        <span class="nav-grip shrink-0 text-neutral-500 dark:text-neutral-400" aria-hidden="true">
                            <svg class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="{{ \App\Support\Ui::ICONS['grip'] }}"/></svg>
                        </span>
                        <svg class="nav-icon size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                        </svg>
                        <span class="nav-label min-w-0 flex-1 truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        @endforeach

        <div data-nav-editbar class="hidden rounded-lg bg-neutral-100 p-3 text-xs dark:bg-white/5">
            <p class="text-neutral-500 dark:text-neutral-400">{{ __('app.nav.reorder_hint') }}</p>
            <div class="mt-2 flex items-center gap-2">
                <button type="button" data-nav-done class="rounded-md bg-brand-600 px-3 py-1.5 font-semibold text-white transition hover:bg-brand-500">
                    {{ __('app.nav.reorder_done') }}
                </button>
                <button type="button" data-nav-reset
                        class="grow whitespace-nowrap rounded-md px-3 py-1.5 font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-white/5">
                    {{ __('app.nav.reorder_reset') }}
                </button>
            </div>
        </div>
    </nav>

    <div class="lg:hidden">@include('partials.lang-list')</div>

    <div class="sidebar-user border-t border-neutral-200 p-4 dark:border-white/5">
        <div class="relative" data-dropdown>
            <div data-dropdown-menu
                 class="absolute bottom-full left-0 z-10 mb-2 hidden w-full overflow-hidden rounded-xl border border-neutral-200 bg-white py-1 shadow-xl shadow-neutral-950/10 dark:border-white/10 dark:bg-neutral-900 dark:shadow-black/50">
                @if ($user->is_guest)
                    <a href="{{ route('profile.edit') }}" class="{{ $menuItem }}">
                        @include('partials.icon', ['name' => 'sparkles', 'class' => 'size-4.5'])
                        {{ __('app.guest.claim_title') }}
                    </a>
                @else
                    <a href="{{ route('profile.edit') }}" class="{{ $menuItem }}">
                        @include('partials.icon', ['name' => 'user-circle', 'class' => 'size-4.5'])
                        {{ __('app.nav.profile') }}
                    </a>
                @endif
                <button type="button" data-nav-reorder class="{{ $menuItem }}">
                    @include('partials.icon', ['name' => 'bars', 'class' => 'size-4.5'])
                    {{ __('app.nav.reorder') }}
                </button>
                <button type="button" data-dialog-open="logout-dialog" class="{{ $menuItem }}">
                    @include('partials.icon', ['name' => 'logout', 'class' => 'size-4.5'])
                    {{ __('app.nav.logout') }}
                </button>
            </div>

            <button type="button" data-dropdown-trigger
                    class="flex w-full items-center gap-3 rounded-xl p-2 text-left transition hover:bg-neutral-100 dark:hover:bg-white/5">
                @include('partials.avatar', ['name' => $user->name, 'guest' => $user->is_guest, 'color' => null, 'photo' => $user->photoUrl(), 'title' => null, 'class' => 'size-9', 'text' => 'text-sm'])
                <span class="sidebar-user-text min-w-0 flex-1">
                    <span class="block truncate text-sm font-medium text-neutral-900 dark:text-white">{{ $user->name }}</span>
                    <span class="block truncate text-xs text-neutral-500 dark:text-neutral-400">{{ $user->is_guest ? __('app.guest.session') : $user->email }}</span>
                </span>
                <svg class="sidebar-user-text size-4 shrink-0 text-neutral-500 dark:text-neutral-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 15 3.75 3.75L15.75 15m-7.5-6L12 5.25 15.75 9"/>
                </svg>
            </button>
        </div>
    </div>
</aside>

<header class="sticky top-0 z-30 flex h-14 items-center justify-between gap-3 border-b border-neutral-200 bg-white/90 px-4 backdrop-blur dark:border-white/5 dark:bg-neutral-950/90 lg:hidden">
    <div class="flex items-center gap-2">
        <button type="button" data-sidebar-toggle aria-label="{{ __('app.nav.menu') }}"
                class="rounded-lg p-1.5 text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-white/5 dark:hover:text-white">
            @include('partials.icon', ['name' => 'bars', 'class' => 'size-5'])
        </button>
        <a href="{{ route('dashboard') }}" class="focus:outline-none">@include('partials.logo')</a>
    </div>
    <div class="flex items-center gap-1">
        @if ($user->is_guest)
            @include('partials.guest-banner')
        @endif
        @include('partials.alerts')
        @include('partials.theme-toggle')
    </div>
</header>

<div class="app-shell lg:pl-72">
    @include('partials.impersonation-banner')
    <div class="mx-auto hidden max-w-[1720px] items-center justify-between gap-4 px-4 pt-4 sm:px-6 lg:flex lg:px-8">
        <div class="min-w-0">@yield('breadcrumb')</div>
        <div class="flex shrink-0 items-center gap-2">
            @if ($user->is_guest)
                @include('partials.guest-banner')
            @endif
            @include('partials.alerts')
            @include('partials.theme-toggle')
            @include('partials.lang-dropdown')
        </div>
    </div>

    <main class="mx-auto max-w-[1720px] px-4 py-6 sm:px-6 lg:px-8 lg:pt-3">
        <div class="lg:hidden">@yield('breadcrumb')</div>

        @yield('content')
    </main>
</div>

@include('partials.logout-confirm')
@include('partials.confirm-modal')
@include('partials.toast')

@stack('scripts')
</body>
</html>
