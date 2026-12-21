@php($languages = \App\Http\Middleware\SetLocale::LANGUAGES)

<div class="relative" data-dropdown>
    <button type="button" data-dropdown-trigger aria-label="{{ __('app.common.language') }}"
            class="flex items-center gap-1.5 rounded-md px-2 py-2 hover:bg-neutral-100 dark:hover:bg-white/5">
        @include('partials.flags.'.app()->getLocale(), ['class' => 'h-3.5 w-5'])
        @include('partials.icon', ['name' => 'chevron-down', 'class' => 'size-3 text-neutral-500 dark:text-neutral-400', 'stroke' => 2])
    </button>

    <div data-dropdown-menu class="absolute right-0 z-50 mt-1.5 hidden w-44 overflow-hidden rounded-lg border border-neutral-200 bg-white shadow-lg dark:border-white/10 dark:bg-neutral-900">
        @foreach ($languages as $locale => $name)
            <a href="{{ route('locale.switch', $locale) }}"
               class="flex items-center gap-3 px-3.5 py-2.5 text-sm hover:bg-neutral-100 dark:hover:bg-white/5 {{ ! $loop->last ? 'border-b border-neutral-100 dark:border-white/5' : '' }} {{ app()->getLocale() === $locale ? 'font-semibold text-neutral-900 dark:text-white' : 'text-neutral-600 dark:text-neutral-300' }}">
                @include('partials.flags.'.$locale, ['class' => 'h-3.5 w-5'])
                <span class="flex-1">{{ $name }}</span>
                @if (app()->getLocale() === $locale)
                    @include('partials.icon', ['name' => 'check', 'stroke' => 2])
                @endif
            </a>
        @endforeach
    </div>
</div>
