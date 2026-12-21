@php($languages = \App\Http\Middleware\SetLocale::LANGUAGES)

<div class="relative border-t border-neutral-200 dark:border-white/5" data-dropdown>
    <div data-dropdown-menu class="absolute bottom-full left-0 z-10 hidden w-full border-t border-neutral-200 bg-white shadow-xl shadow-neutral-950/10 dark:border-white/10 dark:bg-neutral-900 dark:shadow-black/50">
        @foreach ($languages as $locale => $name)
            <a href="{{ route('locale.switch', $locale) }}"
               class="flex items-center gap-3 px-5 py-3 text-sm {{ ! $loop->last ? 'border-b border-neutral-100 dark:border-white/5' : '' }} {{ app()->getLocale() === $locale ? 'font-semibold text-neutral-900 dark:text-white' : 'text-neutral-600 hover:bg-neutral-50 dark:text-neutral-400 dark:hover:bg-white/5' }}">
                @include('partials.flags.'.$locale, ['class' => 'h-3.5 w-5'])
                <span class="flex-1">{{ $name }}</span>
                @if (app()->getLocale() === $locale)
                    @include('partials.icon', ['name' => 'check', 'stroke' => 2])
                @endif
            </a>
        @endforeach
    </div>

    <button type="button" data-dropdown-trigger aria-label="{{ __('app.common.language') }}"
            class="flex w-full items-center gap-3 px-5 py-3 text-sm text-neutral-600 hover:bg-neutral-50 dark:text-neutral-400 dark:hover:bg-white/5">
        @include('partials.flags.'.app()->getLocale(), ['class' => 'h-3.5 w-5'])
        <span class="flex-1 text-left font-medium text-neutral-900 dark:text-white">{{ $languages[app()->getLocale()] }}</span>
        @include('partials.icon', ['name' => 'chevron-down', 'class' => 'size-3 rotate-180', 'stroke' => 2])
    </button>
</div>
