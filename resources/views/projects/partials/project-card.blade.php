@php($progress = $project->tasks_count ? (int) round($project->done_count / $project->tasks_count * 100) : 0)
<a href="{{ route('projects.show', $project) }}"
   class="group flex flex-col rounded-xl bg-white p-5 shadow-sm ring-1 ring-neutral-200 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-brand-300 dark:bg-neutral-900 dark:ring-white/10 dark:hover:ring-brand-500/40">
    <div class="flex items-start gap-3">
        <span class="grid size-10 shrink-0 place-items-center rounded-lg text-sm font-bold" style="background-color: {{ $project->color }}; color: {{ \App\Support\Colors::contrast($project->color) }}">
            {{ Str::substr($project->key, 0, 2) }}
        </span>
        <div class="min-w-0 flex-1">
            <h3 class="truncate font-semibold text-neutral-900 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-300">{{ $project->name }}</h3>
            <p class="text-xs font-medium uppercase tracking-wider text-neutral-500 dark:text-neutral-400">{{ $project->key }}</p>
        </div>
        @if ($project->overdue_count ?? 0)
            <span class="shrink-0 rounded-md bg-red-500/10 px-2 py-0.5 text-xs font-medium text-red-700 dark:text-red-300" title="{{ __('app.projects.overdue') }}">
                {{ trans_choice('app.projects.overdue_count', $project->overdue_count, ['count' => $project->overdue_count]) }}
            </span>
        @endif
    </div>

    @if ($project->description)
        <p class="mt-3 line-clamp-2 text-sm text-neutral-600 dark:text-neutral-400">{{ Str::limit(strip_tags($project->description), 160) }}</p>
    @endif

    <div class="mt-auto pt-4">
        <div class="mb-1.5 flex items-center justify-between text-xs text-neutral-500 dark:text-neutral-400">
            <span>{{ trans_choice('app.projects.tasks_count', $project->tasks_count, ['count' => $project->tasks_count]) }}</span>
            <span class="tabular-nums">{{ $progress }}%</span>
        </div>
        <div class="h-1.5 overflow-hidden rounded-full bg-neutral-100 dark:bg-white/10">
            <div class="progress-bar h-full rounded-full bg-brand-500" style="width: {{ $progress }}%"></div>
        </div>
        @if ($project->ends_on)
            <p class="mt-3 flex items-center gap-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                @include('partials.icon', ['name' => 'calendar', 'class' => 'size-3.5'])
                {{ __('app.projects.ends', ['date' => $project->ends_on->isoFormat('ll')]) }}
            </p>
        @endif
    </div>
</a>
