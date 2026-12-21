<div class="mb-6 flex flex-col gap-3 rounded-xl border border-amber-300/60 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-100 sm:flex-row sm:items-center">
    @include('partials.icon', ['name' => 'info', 'class' => 'hidden size-5 text-amber-600 sm:block dark:text-amber-300'])
    <p class="flex-1">{{ __('app.guest.banner', ['hours' => \App\Support\Guests::TTL_HOURS]) }}</p>
    <div class="flex shrink-0 flex-wrap gap-2">
        <a href="{{ route('projects.export-all') }}"
           class="inline-flex items-center gap-1.5 rounded-md bg-white/70 px-3 py-1.5 font-medium ring-1 ring-inset ring-amber-300 transition hover:bg-white dark:bg-white/5 dark:ring-amber-300/30 dark:hover:bg-white/10">
            @include('partials.icon', ['name' => 'download'])
            {{ __('app.guest.banner_export') }}
        </a>
        <a href="{{ route('profile.edit') }}"
           class="inline-flex items-center gap-1.5 rounded-md bg-amber-600 px-3 py-1.5 font-semibold text-white transition hover:bg-amber-500">
            {{ __('app.guest.banner_claim') }}
        </a>
    </div>
</div>
