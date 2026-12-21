@extends('layouts.app')

@section('title', __('app.projects.new'))

@php($ui = \App\Support\Ui::class)

@section('breadcrumb')
    @include('partials.breadcrumb', ['items' => [[__('app.nav.projects'), route('projects.index')], [__('app.projects.new'), null]]])
@endsection

@section('content')
    <div class="mx-auto max-w-3xl">
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ __('app.projects.new') }}</h1>
        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.projects.new_hint') }}</p>

        <form method="POST" action="{{ route('projects.store') }}" class="{{ $ui::CARD }} mt-6 flex flex-col gap-5 sm:p-7">
            @csrf
            @include('projects.partials.form')

            <fieldset>
                <legend class="{{ $ui::LABEL }}">{{ __('app.projects.template') }}</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (\App\Support\ProjectTemplates::TEMPLATES as $key => $columns)
                        <label class="template-option relative flex cursor-pointer flex-col gap-3 rounded-xl p-4 ring-1 ring-neutral-200 transition hover:ring-brand-300 dark:ring-white/10 dark:hover:ring-brand-500/40">
                            <input type="radio" name="template" value="{{ $key }}" class="peer sr-only" @checked(old('template', 'software') === $key)>
                            <span class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-neutral-900 dark:text-white">{{ __('app.templates.'.$key) }}</span>
                                <span class="template-check grid size-5 place-items-center rounded-full ring-1 ring-neutral-300 dark:ring-white/20">
                                    @include('partials.icon', ['name' => 'check', 'class' => 'size-3', 'stroke' => 3])
                                </span>
                            </span>
                            <span class="flex flex-wrap gap-1.5">
                                @foreach ($columns as [$column, $color])
                                    <span class="inline-flex items-center gap-1.5 rounded-md bg-neutral-100 px-2 py-1 text-xs text-neutral-600 dark:bg-white/5 dark:text-neutral-300">
                                        <span class="size-2 rounded-full" style="background-color: {{ $color }}"></span>
                                        {{ __('app.templates.columns.'.$column) }}
                                    </span>
                                @endforeach
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="flex justify-end gap-2 border-t border-neutral-100 pt-5 dark:border-white/5">
                <a href="{{ route('projects.index') }}" class="{{ $ui::BTN_SECONDARY }}">{{ __('app.common.cancel') }}</a>
                <button type="submit" class="{{ $ui::BTN_PRIMARY }}">{{ __('app.projects.create') }}</button>
            </div>
        </form>
    </div>
@endsection
