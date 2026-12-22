@php($ui = \App\Support\Ui::class)
<div class="relative" data-dropdown>
    <button type="button" data-dropdown-trigger
            class="inline-flex items-center gap-1.5 rounded-full bg-brand-600 py-1.5 pl-2 pr-3 text-xs font-semibold text-white shadow-sm transition hover:bg-brand-500 dark:bg-brand-500 dark:hover:bg-brand-400">
        @include('partials.icon', ['name' => 'clock', 'class' => 'size-4', 'stroke' => 2])
        <span class="hidden sm:inline">{{ __('app.guest.session') }}</span>
        <span class="sm:hidden">{{ __('app.guest.short') }}</span>
    </button>

    <div data-dropdown-menu class="absolute right-0 z-50 mt-1.5 hidden w-72 max-w-[calc(100vw-2rem)] rounded-xl border border-neutral-200 bg-white p-4 shadow-xl shadow-neutral-950/10 dark:border-white/10 dark:bg-neutral-900 dark:shadow-black/50">
        <p class="text-sm font-semibold text-neutral-900 dark:text-white">{{ __('app.guest.session') }}</p>
        <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-300">{{ __('app.guest.banner', ['hours' => \App\Support\Guests::TTL_HOURS]) }}</p>
        <div class="mt-3 grid gap-2">
            @if (\App\Http\Controllers\Auth\RegisterController::open())
                <a href="{{ route('profile.edit') }}" class="{{ $ui::BTN_PRIMARY }} justify-center">
                    @include('partials.icon', ['name' => 'sparkles'])
                    {{ __('app.guest.banner_claim') }}
                </a>
            @endif
            <a href="{{ route('projects.export-all') }}" class="{{ $ui::BTN_SECONDARY }} justify-center">
                @include('partials.icon', ['name' => 'download'])
                {{ __('app.guest.banner_export') }}
            </a>
        </div>
    </div>
</div>
