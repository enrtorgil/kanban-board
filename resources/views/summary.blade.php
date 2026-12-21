@extends('layouts.app')

@section('title', __('app.nav.summary'))

@php($ui = \App\Support\Ui::class)
@php($eventIcons = ['created' => 'plus', 'imported' => 'upload', 'status' => 'chevron-right', 'assignee' => 'user', 'start_on' => 'calendar', 'due_on' => 'calendar', 'estimate' => 'clock', 'labels' => 'tag'])

@section('content')
    <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ __('app.nav.summary') }}</h1>

    @if ($projects->isEmpty())
        @include('projects.partials.empty')
    @else
        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
            {{ __('app.summary.digest', [
                'open' => trans_choice('app.summary.open', $stats['open'], ['count' => $stats['open']]),
                'projects' => trans_choice('app.summary.projects', $stats['projects'], ['count' => $stats['projects']]),
                'overdue' => trans_choice('app.summary.overdue', $stats['overdue'], ['count' => $stats['overdue']]),
                'done' => trans_choice('app.summary.done', $stats['done_week'], ['count' => $stats['done_week']]),
            ]) }}
        </p>

        <div class="mt-6 grid items-start gap-6 lg:grid-cols-5">
            <div class="space-y-6 lg:col-span-3">
                <section class="{{ $ui::PANEL }}">
                    <h2 class="border-b border-neutral-100 px-5 py-3.5 text-base font-semibold text-neutral-900 dark:border-white/5 dark:text-white">{{ __('app.summary.due_soon') }}</h2>
                    <div class="divide-y divide-neutral-100 dark:divide-white/5">
                        @forelse ($dueSoon as $task)
                            <a href="{{ route('projects.tasks.show', [$task->project, $task]) }}" class="flex items-center gap-4 px-5 py-3 transition hover:bg-neutral-50 dark:hover:bg-white/5">
                                <span @class([
                                    'flex w-11 shrink-0 flex-col items-center rounded-lg py-1.5 leading-none',
                                    'bg-red-500/10 text-red-700 dark:text-red-300' => $task->isOverdue(),
                                    'bg-amber-500/15 text-amber-700 dark:text-amber-300' => $task->due_on->isToday(),
                                    'bg-neutral-100 text-neutral-700 dark:bg-white/5 dark:text-neutral-200' => ! $task->isOverdue() && ! $task->due_on->isToday(),
                                ])>
                                    <span class="text-[10px] font-semibold uppercase">{{ rtrim($task->due_on->isoFormat('MMM'), '.') }}</span>
                                    <span class="mt-0.5 text-lg font-bold tabular-nums">{{ $task->due_on->day }}</span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-medium text-neutral-800 dark:text-neutral-100">{{ $task->title }}</span>
                                    <span class="mt-0.5 flex items-center gap-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                                        <span class="truncate">{{ $task->key() }} - {{ $task->status->name }}</span>
                                    </span>
                                </span>
                                @if ($task->assignee)
                                    @include('partials.avatar', ['name' => $task->assignee->name, 'color' => $task->assignee->color, 'photo' => $task->assignee->photoUrl(), 'class' => 'size-7', 'text' => 'text-[10px]', 'title' => $task->assignee->name])
                                @endif
                            </a>
                        @empty
                            <p class="px-5 py-6 text-center text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.summary.nothing_due') }}</p>
                        @endforelse
                    </div>
                </section>

                <section class="{{ $ui::PANEL }}">
                    <div class="flex items-center justify-between border-b border-neutral-100 px-5 py-3.5 dark:border-white/5">
                        <h2 class="text-base font-semibold text-neutral-900 dark:text-white">{{ __('app.summary.your_projects') }}</h2>
                        <a href="{{ route('projects.index') }}" class="text-sm font-medium text-brand-600 hover:text-brand-500 dark:text-brand-400">{{ __('app.summary.view_all') }}</a>
                    </div>
                    <div class="divide-y divide-neutral-100 dark:divide-white/5">
                        @foreach ($projects as $project)
                            @php($progress = $project->tasks_count ? (int) round($project->done_count / $project->tasks_count * 100) : 0)
                            <a href="{{ route('projects.show', $project) }}" class="flex items-center gap-4 px-5 py-3.5 transition hover:bg-neutral-50 dark:hover:bg-white/5">
                                <span class="grid size-9 shrink-0 place-items-center rounded-lg text-xs font-bold" style="background-color: {{ $project->color }}; color: {{ \App\Support\Colors::contrast($project->color) }}">{{ Str::substr($project->key, 0, 2) }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center gap-1.5">
                                        <span class="truncate text-sm font-medium text-neutral-800 dark:text-neutral-100">{{ $project->name }}</span>
                                        @if ($project->is_favorite)
                                            <span class="text-amber-500 dark:text-amber-400" title="{{ __('app.summary.favorite') }}">@include('partials.star', ['filled' => true, 'class' => 'size-3.5'])</span>
                                        @endif
                                    </span>
                                    <span class="mt-0.5 block truncate text-xs text-neutral-500 dark:text-neutral-400">
                                        {{ $project->key }} - {{ trans_choice('app.projects.tasks_count', $project->tasks_count, ['count' => $project->tasks_count]) }}
                                        @if ($project->overdue_count)
                                            - <span class="text-red-600 dark:text-red-400">{{ trans_choice('app.projects.overdue_count', $project->overdue_count, ['count' => $project->overdue_count]) }}</span>
                                        @endif
                                    </span>
                                </span>
                                <span class="hidden w-40 shrink-0 items-center gap-3 sm:flex">
                                    <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-neutral-100 dark:bg-white/10">
                                        <span class="progress-bar block h-full rounded-full bg-brand-500" style="width: {{ $progress }}%"></span>
                                    </span>
                                    <span class="w-9 text-right text-xs tabular-nums text-neutral-500 dark:text-neutral-400">{{ $progress }}%</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
            </div>

            <section class="{{ $ui::PANEL }} lg:col-span-2">
                <h2 class="border-b border-neutral-100 px-5 py-3.5 text-base font-semibold text-neutral-900 dark:border-white/5 dark:text-white">{{ __('app.summary.activity') }}</h2>
                @if ($activity->isEmpty())
                    <p class="px-5 py-6 text-center text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.summary.no_activity') }}</p>
                @else
                    <ol class="px-5 py-4">
                        @foreach ($activity as $entry)
                            <li class="relative flex gap-3 pb-5 last:pb-0">
                                @unless ($loop->last)
                                    <span class="absolute left-3.5 top-7 bottom-0 -ml-px w-px bg-neutral-200 dark:bg-white/10" aria-hidden="true"></span>
                                @endunless
                                <span @class([
                                    'relative grid size-7 shrink-0 place-items-center rounded-full',
                                    'bg-brand-500/15 text-brand-600 dark:text-brand-300' => in_array($entry->event, ['created', 'imported'], true),
                                    'bg-neutral-100 text-neutral-500 dark:bg-white/10 dark:text-neutral-400' => ! in_array($entry->event, ['created', 'imported'], true),
                                ])>
                                    @include('partials.icon', ['name' => $eventIcons[$entry->event] ?? 'pencil', 'class' => 'size-3.5', 'stroke' => '2'])
                                </span>
                                <div class="min-w-0 flex-1 pt-0.5">
                                    <a href="{{ route('projects.tasks.show', [$entry->task->project, $entry->task]) }}" class="block text-sm text-neutral-700 hover:text-brand-600 dark:text-neutral-300 dark:hover:text-brand-400">
                                        {{ __('app.activity.short.'.$entry->event, ['key' => $entry->task->key()]) }}
                                    </a>
                                    <p class="truncate text-xs text-neutral-500 dark:text-neutral-400">{{ $entry->task->title }}</p>
                                    <time datetime="{{ $entry->created_at->toIso8601String() }}" class="text-xs text-neutral-400 dark:text-neutral-500">{{ $entry->created_at->diffForHumans() }}</time>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>
    @endif
@endsection
