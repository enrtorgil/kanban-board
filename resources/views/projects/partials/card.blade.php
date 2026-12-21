@php
    $key = $project->key.'-'.$task->number;
    $done = $task->completed_at !== null;
    $overdue = ! $done && $task->due_on?->isBefore(today());
@endphp
<article data-card="{{ $task->number }}"
         data-href="{{ route('projects.tasks.show', [$project, $task]) }}"
         data-search="{{ Str::lower($key.' '.$task->title) }}"
         data-assignee="{{ $task->assignee_id ?? 'none' }}"
         data-priority="{{ $task->priority->value }}"
         data-type="{{ $task->type->value }}"
         data-labels="{{ $task->labels->pluck('id')->implode(',') }}"
         class="board-card group relative rounded-lg bg-white p-3 shadow-sm ring-1 ring-neutral-200 transition hover:ring-brand-300 dark:bg-neutral-800 dark:ring-white/5 dark:hover:ring-brand-500/40 {{ $done ? 'is-done' : '' }}">
    @if ($task->labels->isNotEmpty())
        <div class="mb-2 flex flex-wrap gap-1 pr-6">
            @foreach ($task->labels as $label)
                <span class="label-chip rounded px-1.5 py-0.5 text-[11px] font-semibold leading-tight" style="--label: {{ $label->color }}">{{ $label->name }}</span>
            @endforeach
        </div>
    @endif

    <a href="{{ route('projects.tasks.show', [$project, $task]) }}" draggable="false"
       class="block pr-6 text-sm leading-snug text-neutral-800 [overflow-wrap:anywhere] transition-colors hover:text-brand-600 focus:outline-none focus-visible:text-brand-600 dark:text-neutral-100 dark:hover:text-brand-400 dark:focus-visible:text-brand-400">{{ $task->title }}</a>

    <button type="button" data-card-menu aria-label="{{ __('app.common.actions') }}" aria-haspopup="menu"
            class="card-menu-btn absolute right-1.5 top-1.5 rounded-md p-1 text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-white/10 dark:hover:text-white">
        @include('partials.icon', ['name' => 'dots', 'class' => 'size-4.5', 'stroke' => 2])
    </button>

    <div class="mt-2.5 flex flex-wrap items-center gap-x-2 gap-y-1.5">
        <span class="flex shrink-0 items-center gap-1.5">
            @include('partials.type-icon', ['type' => $task->type])
            <span class="card-key whitespace-nowrap text-xs font-semibold text-neutral-500 dark:text-neutral-400">{{ $key }}</span>
        </span>

        <span class="ml-auto flex items-center gap-1.5 whitespace-nowrap">
            @if ($task->due_on)
                <span class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[11px] font-medium {{ $overdue ? 'bg-red-500/10 text-red-700 dark:text-red-300' : 'bg-neutral-100 text-neutral-600 dark:bg-white/5 dark:text-neutral-300' }}"
                      title="{{ __('app.tasks.due_on') }}: {{ $task->due_on->isoFormat('ll') }}">
                    @include('partials.icon', ['name' => 'calendar', 'class' => 'size-3'])
                    {{ $task->due_on->isoFormat('D MMM') }}
                </span>
            @endif
            @if ($task->subtasks_count)
                <span class="inline-flex items-center gap-0.5 text-[11px] font-medium {{ $task->subtasks_done_count === $task->subtasks_count ? 'text-green-600 dark:text-green-400' : 'text-neutral-500 dark:text-neutral-400' }}"
                      title="{{ __('app.subtasks.title') }}">
                    @include('partials.icon', ['name' => 'checklist', 'class' => 'size-3.5'])
                    {{ $task->subtasks_done_count }}/{{ $task->subtasks_count }}
                </span>
            @endif
            @if ($task->comments_count)
                <span class="inline-flex items-center gap-0.5 text-[11px] font-medium text-neutral-500 dark:text-neutral-400" title="{{ __('app.comments.title') }}">
                    @include('partials.icon', ['name' => 'chat', 'class' => 'size-3.5'])
                    {{ $task->comments_count }}
                </span>
            @endif
            @if ($task->estimate !== null)
                <span class="rounded-full bg-neutral-100 px-1.5 text-[11px] font-semibold tabular-nums text-neutral-600 dark:bg-white/10 dark:text-neutral-300" title="{{ __('app.tasks.estimate') }}">{{ $task->estimate }}</span>
            @endif
            @include('partials.priority-icon', ['priority' => $task->priority])
            @if ($task->assignee)
                @include('partials.avatar', ['name' => $task->assignee->name, 'color' => $task->assignee->color, 'photo' => $task->assignee->photoUrl(), 'class' => 'size-6', 'text' => 'text-[10px]', 'title' => $task->assignee->name])
            @else
                <span class="grid size-6 place-items-center rounded-full bg-neutral-100 text-neutral-400 dark:bg-white/5 dark:text-neutral-500" title="{{ __('app.tasks.unassigned') }}">
                    @include('partials.icon', ['name' => 'user', 'class' => 'size-3.5'])
                </span>
            @endif
        </span>
    </div>
</article>
