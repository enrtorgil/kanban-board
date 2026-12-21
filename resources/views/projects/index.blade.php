@extends('layouts.app')

@section('title', __('app.nav.projects'))

@php($ui = \App\Support\Ui::class)

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ __('app.nav.projects') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.projects.subtitle') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" data-dialog-open="import-dialog" class="{{ $ui::BTN_SECONDARY }}">
                @include('partials.icon', ['name' => 'upload'])
                {{ __('app.transfer.import') }}
            </button>
            @if ($projects->isNotEmpty() || $archivedCount)
                <a href="{{ route('projects.export-all') }}" class="{{ $ui::BTN_SECONDARY }}">
                    @include('partials.icon', ['name' => 'download'])
                    {{ __('app.projects.export_all') }}
                </a>
            @endif
            <a href="{{ route('projects.create') }}" class="{{ $ui::BTN_PRIMARY }}">
                @include('partials.icon', ['name' => 'plus'])
                {{ __('app.projects.new') }}
            </a>
        </div>
    </div>

    @if ($archivedCount || $archived)
        <div data-segmented class="mt-6 inline-flex rounded-lg bg-neutral-200/70 p-1 text-sm font-medium dark:bg-white/5">
            <a href="{{ route('projects.index') }}" @if (! $archived) aria-current="page" @endif
               class="rounded-md px-3.5 py-1.5 transition {{ $archived ? 'text-neutral-600 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white' : 'bg-white text-neutral-900 shadow-sm dark:bg-neutral-800 dark:text-white' }}">
                {{ __('app.projects.active') }}
            </a>
            <a href="{{ route('projects.index', ['archived' => 1]) }}" @if ($archived) aria-current="page" @endif
               class="rounded-md px-3.5 py-1.5 transition {{ $archived ? 'bg-white text-neutral-900 shadow-sm dark:bg-neutral-800 dark:text-white' : 'text-neutral-600 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white' }}">
                {{ __('app.projects.archived_tab') }} <span class="ml-1 text-neutral-400">{{ $archivedCount }}</span>
            </a>
        </div>
    @endif

    @if ($projects->isEmpty())
        @if ($archived)
            <p class="mt-10 text-center text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.projects.no_archived') }}</p>
        @else
            @include('projects.partials.empty')
        @endif
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
            @foreach ($projects as $project)
                @include('projects.partials.project-card', ['project' => $project])
            @endforeach
        </div>
    @endif

    @include('projects.partials.import-dialog')
@endsection
