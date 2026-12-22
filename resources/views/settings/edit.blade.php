@extends('layouts.app')

@section('title', __('app.nav.settings'))

@php
    $ui = \App\Support\Ui::class;
    $languages = \App\Http\Middleware\SetLocale::LANGUAGES;
@endphp

@section('content')
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ __('app.nav.settings') }}</h1>
        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.settings.subtitle') }}</p>
    </div>

    <div class="mt-6 grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div class="space-y-6">
            <section class="{{ $ui::CARD }} sm:p-6">
                <h2 class="text-base font-semibold text-neutral-900 dark:text-white">{{ __('app.settings.theme') }}</h2>
                <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.settings.theme_hint') }}</p>
                <div class="mt-4 grid grid-cols-3 gap-3">
                    @foreach (['light' => 'M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z', 'dark' => 'M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z', 'system' => 'M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25'] as $mode => $icon)
                        <label class="choice-card flex cursor-pointer flex-col items-center gap-2 rounded-xl p-4 text-sm font-medium text-neutral-700 ring-1 ring-neutral-200 transition hover:ring-brand-300 dark:text-neutral-300 dark:ring-white/10 dark:hover:ring-brand-500/40">
                            <input type="radio" name="theme" value="{{ $mode }}" data-theme-choice class="sr-only">
                            @include('partials.icon', ['name' => $icon, 'class' => 'size-6'])
                            {{ __('app.settings.theme_'.$mode) }}
                        </label>
                    @endforeach
                </div>
            </section>

            <form method="POST" action="{{ route('settings.update') }}" class="{{ $ui::CARD }} flex flex-col gap-6 sm:p-6">
                @csrf
                @method('PUT')
                <div>
                    <h2 class="text-base font-semibold text-neutral-900 dark:text-white">{{ __('app.settings.palette') }}</h2>
                    <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.settings.palette_hint') }}</p>
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-3 2xl:grid-cols-4">
                        @foreach ($palettes as $key => $shades)
                            <label class="choice-card flex cursor-pointer items-center gap-2.5 rounded-xl p-3 ring-1 ring-neutral-200 transition hover:ring-brand-300 dark:ring-white/10 dark:hover:ring-brand-500/40">
                                <input type="radio" name="palette" value="{{ $key }}" data-palette-option data-preview data-shades="{{ json_encode($shades) }}" class="sr-only" @checked(old('palette', $palette) === $key)>
                                <span class="flex shrink-0 -space-x-1.5">
                                    @foreach (['300', '500', '700'] as $step)
                                        <span class="size-5 rounded-full ring-2 ring-white dark:ring-neutral-900" style="background-color: {{ $shades[$step] }}"></span>
                                    @endforeach
                                </span>
                                <span class="truncate text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('app.settings.palettes.'.$key) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="{{ $ui::BTN_PRIMARY }}">{{ __('app.common.save') }}</button>
                </div>
            </form>
        </div>

        <div class="space-y-6">
            <section class="{{ $ui::CARD }} sm:p-6">
                <h2 class="text-base font-semibold text-neutral-900 dark:text-white">{{ __('app.transfer.title') }}</h2>
                <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.settings.data_hint') }}</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('projects.export-all') }}" class="{{ $ui::BTN_SECONDARY }}">
                        @include('partials.icon', ['name' => 'download'])
                        {{ __('app.projects.export_all') }}
                    </a>
                    <button type="button" data-dialog-open="import-dialog" class="{{ $ui::BTN_SECONDARY }}">
                        @include('partials.icon', ['name' => 'upload'])
                        {{ __('app.transfer.import') }}
                    </button>
                </div>
            </section>

            <form method="POST" action="{{ route('settings.update') }}" class="{{ $ui::CARD }} sm:p-6">
                @csrf
                @method('PUT')
                <h2 class="text-base font-semibold text-neutral-900 dark:text-white">
                    <label for="locale">{{ __('app.settings.language') }}</label>
                </h2>
                <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.settings.language_hint') }}</p>
                <div class="mt-4 flex gap-2">
                    <select id="locale" name="locale" data-searchable class="{{ $ui::INPUT }}">
                        @foreach ($languages as $code => $name)
                            <option value="{{ $code }}" data-icon="{{ view('partials.flags.'.$code, ['class' => 'h-3.5 w-5'])->render() }}" @selected(old('locale', $user->locale ?: app()->getLocale()) === $code)>{{ $name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="{{ $ui::BTN_PRIMARY }} shrink-0">{{ __('app.common.save') }}</button>
                </div>
            </form>

            @if ($user->isSuperadmin())
                <form method="POST" action="{{ route('settings.instance') }}" class="{{ $ui::CARD }} flex flex-col gap-5 sm:p-6">
                    @csrf
                    @method('PUT')
                    <div>
                        <h2 class="text-base font-semibold text-neutral-900 dark:text-white">{{ __('app.settings.instance') }}</h2>
                        <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">{{ \App\Support\Demo::enabled() ? __('app.demo.instance_locked') : __('app.settings.instance_hint') }}</p>
                    </div>
                    <div class="space-y-1">
                        @include('partials.toggle', ['name' => 'allow_registration', 'checked' => $instance['allow_registration'], 'label' => __('app.settings.allow_registration')])
                        <p class="{{ $ui::HINT }} pl-14">{{ __('app.settings.allow_registration_hint') }}</p>
                    </div>
                    <div class="space-y-1">
                        @include('partials.toggle', ['name' => 'allow_guests', 'checked' => $instance['allow_guests'], 'label' => __('app.settings.allow_guests')])
                        <p class="{{ $ui::HINT }} pl-14">{{ __('app.settings.allow_guests_hint', ['hours' => \App\Support\Guests::TTL_HOURS]) }}</p>
                    </div>
                    <div>
                        <label for="default_palette" class="{{ $ui::LABEL }}">{{ __('app.settings.default_palette') }}</label>
                        <select id="default_palette" name="default_palette" data-searchable class="{{ $ui::INPUT }}">
                            @foreach ($palettes as $key => $shades)
                                <option value="{{ $key }}" data-dot="{{ $shades['500'] }}" @selected($instance['default_palette'] === $key)>{{ __('app.settings.palettes.'.$key) }}</option>
                            @endforeach
                        </select>
                        <p class="{{ $ui::HINT }}">{{ __('app.settings.default_palette_hint') }}</p>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="{{ $ui::BTN_PRIMARY }} disabled:cursor-not-allowed disabled:opacity-50" @disabled(\App\Support\Demo::enabled())>{{ __('app.common.save') }}</button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    @include('projects.partials.import-dialog')
@endsection
