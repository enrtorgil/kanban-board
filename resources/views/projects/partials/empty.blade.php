@php($ui = \App\Support\Ui::class)
<div class="mt-8 rounded-2xl border-2 border-dashed border-neutral-300 bg-white/60 px-6 py-14 text-center dark:border-white/10 dark:bg-white/[0.02]">
    <svg viewBox="0 0 120 72" fill="none" class="mx-auto h-16 w-28" aria-hidden="true">
        <rect x="2" y="2" width="34" height="68" rx="6" fill="var(--color-brand-100)"/>
        <rect x="43" y="2" width="34" height="68" rx="6" fill="var(--color-brand-100)"/>
        <rect x="84" y="2" width="34" height="68" rx="6" fill="var(--color-brand-100)"/>
        <rect x="7" y="10" width="24" height="16" rx="3" fill="var(--color-brand-400)"/>
        <rect x="7" y="30" width="24" height="12" rx="3" fill="var(--color-brand-300)"/>
        <rect x="48" y="10" width="24" height="20" rx="3" fill="var(--color-brand-500)"/>
        <rect x="89" y="10" width="24" height="12" rx="3" fill="var(--color-brand-600)"/>
    </svg>
    <h2 class="mt-5 text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.projects.empty_title') }}</h2>
    <p class="mx-auto mt-1 max-w-md text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.projects.empty_body') }}</p>
    <div class="mt-6 flex flex-wrap justify-center gap-2">
        <a href="{{ route('projects.create') }}" class="{{ $ui::BTN_PRIMARY }}">
            @include('partials.icon', ['name' => 'plus'])
            {{ __('app.projects.new') }}
        </a>
        <form method="POST" action="{{ route('projects.sample') }}">
            @csrf
            <button type="submit" class="{{ $ui::BTN_SECONDARY }}">
                @include('partials.icon', ['name' => 'sparkles'])
                {{ __('app.projects.sample') }}
            </button>
        </form>
        <button type="button" data-dialog-open="import-dialog" class="{{ $ui::BTN_SECONDARY }}">
            @include('partials.icon', ['name' => 'upload'])
            {{ __('app.transfer.import') }}
        </button>
    </div>
</div>

@include('projects.partials.import-dialog')
