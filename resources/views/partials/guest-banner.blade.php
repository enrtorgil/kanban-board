<div class="mx-4 mb-3 rounded-xl border border-amber-300/60 bg-amber-50 p-3 text-amber-900 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-100">
    <p class="flex items-center gap-1.5 text-xs font-semibold">
        @include('partials.icon', ['name' => 'clock', 'class' => 'size-4 text-amber-600 dark:text-amber-300'])
        {{ __('app.guest.session') }}
    </p>
    <p class="mt-1 text-xs leading-relaxed text-amber-800 dark:text-amber-100/80">{{ __('app.guest.banner', ['hours' => \App\Support\Guests::TTL_HOURS]) }}</p>
    <div class="mt-2.5 grid gap-1.5">
        <a href="{{ route('profile.edit') }}"
           class="inline-flex items-center justify-center rounded-md bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-amber-500">
            {{ __('app.guest.banner_claim') }}
        </a>
        <a href="{{ route('projects.export-all') }}"
           class="inline-flex items-center justify-center gap-1.5 rounded-md bg-white/70 px-3 py-1.5 text-xs font-medium ring-1 ring-inset ring-amber-300 transition hover:bg-white dark:bg-white/5 dark:ring-amber-300/30 dark:hover:bg-white/10">
            @include('partials.icon', ['name' => 'download', 'class' => 'size-3.5'])
            {{ __('app.guest.banner_export') }}
        </a>
    </div>
</div>
