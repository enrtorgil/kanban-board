@extends('layouts.app')

@section('title', __('app.nav.dashboard'))

@php($ui = \App\Support\Ui::class)

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ __('app.dashboard.greeting', ['name' => Str::before(auth()->user()->name, ' ')]) }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.dashboard.subtitle') }}</p>
        </div>
        <a href="{{ route('projects.create') }}" class="{{ $ui::BTN_PRIMARY }}">
            @include('partials.icon', ['name' => 'plus'])
            {{ __('app.projects.new') }}
        </a>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
        @foreach ([
            ['projects', 'M9 4.5v15m6-15v15m-10.875 0h15.75c.621 0 1.125-.504 1.125-1.125V5.625c0-.621-.504-1.125-1.125-1.125H4.125C3.504 4.5 3 5.004 3 5.625v12.75c0 .621.504 1.125 1.125 1.125Z', 'text-brand-600 bg-brand-500/10 dark:text-brand-300 dark:bg-brand-500/15'],
            ['open', \App\Support\Ui::ICONS['clock'], 'text-sky-600 bg-sky-500/10 dark:text-sky-300 dark:bg-sky-500/15'],
            ['done_week', \App\Support\Ui::ICONS['checklist'], 'text-green-600 bg-green-500/10 dark:text-green-300 dark:bg-green-500/15'],
            ['overdue', \App\Support\Ui::ICONS['calendar'], 'text-red-600 bg-red-500/10 dark:text-red-300 dark:bg-red-500/15'],
        ] as [$key, $icon, $tone])
            <div class="{{ $ui::CARD }} flex items-center gap-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl {{ $tone }}">
                    @include('partials.icon', ['name' => $icon, 'class' => 'size-5.5'])
                </span>
                <div class="min-w-0">
                    <p class="text-2xl font-bold tabular-nums text-neutral-900 dark:text-white">{{ $stats[$key] }}</p>
                    <p class="truncate text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.dashboard.stats.'.$key) }}</p>
                </div>
            </div>
        @endforeach
    </div>

    @if ($projects->isEmpty())
        @include('projects.partials.empty')
    @else
        <div class="mt-8 grid gap-6 xl:grid-cols-3">
            <section class="xl:col-span-2">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-neutral-900 dark:text-white">{{ __('app.dashboard.recent_projects') }}</h2>
                    <a href="{{ route('projects.index') }}" class="text-sm font-medium text-brand-600 hover:text-brand-500 dark:text-brand-400">{{ __('app.dashboard.view_all') }}</a>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($projects as $project)
                        @include('projects.partials.project-card', ['project' => $project])
                    @endforeach
                </div>
            </section>

            <div class="space-y-6">
                <section class="{{ $ui::PANEL }}">
                    <h2 class="border-b border-neutral-100 px-5 py-3.5 text-base font-semibold text-neutral-900 dark:border-white/5 dark:text-white">{{ __('app.dashboard.due_soon') }}</h2>
                    @forelse ($dueSoon as $task)
                        <a href="{{ route('projects.tasks.show', [$task->project, $task]) }}" class="flex items-center gap-3 border-b border-neutral-100 px-5 py-3 transition last:border-0 hover:bg-neutral-50 dark:border-white/5 dark:hover:bg-white/5">
                            @include('partials.type-icon', ['type' => $task->type])
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium text-neutral-800 dark:text-neutral-100">{{ $task->title }}</span>
                                <span class="block truncate text-xs text-neutral-500 dark:text-neutral-400">{{ $task->project->key }}-{{ $task->number }} - {{ $task->status->name }}</span>
                            </span>
                            <span class="shrink-0 rounded-md px-2 py-0.5 text-xs font-medium {{ $task->isOverdue() ? 'bg-red-500/10 text-red-700 dark:text-red-300' : 'bg-neutral-100 text-neutral-600 dark:bg-white/5 dark:text-neutral-300' }}">
                                {{ $task->due_on->isoFormat('D MMM') }}
                            </span>
                        </a>
                    @empty
                        <p class="px-5 py-6 text-center text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.dashboard.nothing_due') }}</p>
                    @endforelse
                </section>

                <section class="{{ $ui::PANEL }}">
                    <h2 class="border-b border-neutral-100 px-5 py-3.5 text-base font-semibold text-neutral-900 dark:border-white/5 dark:text-white">{{ __('app.dashboard.activity') }}</h2>
                    @forelse ($activity as $entry)
                        <a href="{{ route('projects.tasks.show', [$entry->task->project, $entry->task]) }}" class="flex gap-3 border-b border-neutral-100 px-5 py-3 transition last:border-0 hover:bg-neutral-50 dark:border-white/5 dark:hover:bg-white/5">
                            @include('partials.avatar', ['name' => $entry->user?->name ?? '?', 'class' => 'size-7', 'text' => 'text-[10px]'])
                            <span class="min-w-0 flex-1 text-sm">
                                <span class="block text-neutral-700 dark:text-neutral-300">
                                    {{ __('app.activity.short.'.$entry->event, ['key' => $entry->task->key()]) }}
                                </span>
                                <span class="block truncate text-xs text-neutral-500 dark:text-neutral-400">{{ $entry->task->title }} - {{ $entry->created_at->diffForHumans() }}</span>
                            </span>
                        </a>
                    @empty
                        <p class="px-5 py-6 text-center text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.dashboard.no_activity') }}</p>
                    @endforelse
                </section>
            </div>
        </div>
    @endif
@endsection
