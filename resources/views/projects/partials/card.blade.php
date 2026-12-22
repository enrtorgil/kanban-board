@php
    $done = $task->completed_at !== null;
    $overdue = ! $done && $task->due_on?->isBefore(today());
@endphp
<article data-card="{{ $task->number }}"
         data-href="{{ route('projects.tasks.show', [$project, $task]) }}"
         data-search="{{ Str::lower('#'.$task->number.' '.$task->title) }}"
         data-assignees="{{ $task->assignees->pluck('id')->implode(',') }}"
         data-priority="{{ $task->priority->value }}"
         data-due="{{ $task->due_on?->toDateString() }}"
         data-done="{{ $done ? 1 : 0 }}"
         data-version="{{ $task->version }}"
         data-labels="{{ $task->labels->pluck('id')->implode(',') }}"
         class="board-card group relative rounded-lg bg-white p-3 shadow-sm ring-1 ring-neutral-200 transition hover:ring-brand-300 dark:bg-neutral-800 dark:ring-white/5 dark:hover:ring-brand-500/40">
    @if ($task->labels->isNotEmpty())
        <div class="mb-2 flex flex-wrap gap-1 pr-6">
            @foreach ($task->labels as $label)
                <span class="label-chip rounded px-1.5 py-0.5 text-[11px] font-semibold leading-tight" style="--label: {{ $label->color }}">{{ $label->name }}</span>
            @endforeach
        </div>
    @endif

    <a href="{{ route('projects.tasks.show', [$project, $task]) }}" draggable="false"
       class="block pr-6 text-sm leading-snug text-neutral-800 [overflow-wrap:anywhere] transition-colors hover:text-brand-600 focus:outline-none focus-visible:text-brand-600 dark:text-neutral-100 dark:hover:text-brand-400 dark:focus-visible:text-brand-400"><span class="font-semibold text-brand-600 dark:text-brand-400">#{{ $task->number }}</span> {{ $task->title }}</a>

    @if ($canEdit ?? true)
        <button type="button" data-card-menu aria-label="{{ __('app.common.actions') }}" aria-haspopup="menu"
                class="card-menu-btn absolute right-1.5 top-1.5 rounded-md p-1 text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-white/10 dark:hover:text-white">
            @include('partials.icon', ['name' => 'dots', 'class' => 'size-4.5', 'stroke' => 2])
        </button>
    @endif

    <div class="mt-2.5 flex items-end gap-2">
        <span class="flex min-w-0 flex-1 flex-wrap items-center gap-1.5 whitespace-nowrap">
            @if ($task->due_on)
                <span class="inline-flex h-5 items-center gap-1 rounded px-1.5 text-[11px] font-medium leading-none {{ $overdue ? 'bg-red-500/10 text-red-700 dark:text-red-300' : 'bg-neutral-100 text-neutral-600 dark:bg-white/5 dark:text-neutral-300' }}"
                      title="{{ __('app.tasks.due_on') }}: {{ $task->due_on->isoFormat('ll') }}">
                    @include('partials.icon', ['name' => 'calendar', 'class' => 'size-3.5'])
                    {{ $task->due_on->isoFormat('D MMM') }}
                </span>
            @endif
            @if ($task->subtasks_count)
                <span class="inline-flex h-5 items-center gap-1 text-[11px] font-medium leading-none {{ $task->subtasks_done_count === $task->subtasks_count ? 'text-green-600 dark:text-green-400' : 'text-neutral-500 dark:text-neutral-400' }}"
                      title="{{ __('app.subtasks.title') }}">
                    @include('partials.icon', ['name' => 'checklist', 'class' => 'size-3.5'])
                    {{ $task->subtasks_done_count }}/{{ $task->subtasks_count }}
                </span>
            @endif
            @if ($task->comments_count)
                <span class="inline-flex h-5 items-center gap-1 text-[11px] font-medium leading-none text-neutral-500 dark:text-neutral-400" title="{{ __('app.comments.title') }}">
                    @include('partials.icon', ['name' => 'chat', 'class' => 'size-3.5'])
                    {{ $task->comments_count }}
                </span>
            @endif
            @if ($task->estimate !== null)
                <span class="inline-grid h-5 min-w-5 place-items-center rounded-full bg-neutral-100 px-1.5 text-[11px] font-semibold leading-none tabular-nums text-neutral-600 dark:bg-white/10 dark:text-neutral-300" title="{{ __('app.tasks.estimate') }}">{{ $task->estimate }}</span>
            @endif
        </span>
        <span class="flex shrink-0 items-center gap-1.5">
            @include('partials.priority-icon', ['priority' => $task->priority])
            @if ($task->assignees->isNotEmpty())
                @include('partials.avatar-stack', ['contacts' => $task->assignees, 'class' => 'size-6', 'text' => 'text-[10px]', 'ring' => 'ring-white dark:ring-neutral-800'])
            @else
                <span class="grid size-6 place-items-center rounded-full bg-neutral-100 text-neutral-400 dark:bg-white/5 dark:text-neutral-500" title="{{ __('app.tasks.unassigned') }}">
                    @include('partials.icon', ['name' => 'user', 'class' => 'size-3.5'])
                </span>
            @endif
        </span>
    </div>
</article>
