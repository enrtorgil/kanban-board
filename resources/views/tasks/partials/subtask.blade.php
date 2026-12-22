<li data-subtask data-url="{{ route('projects.subtasks.update', [$project, $task, $subtask]) }}" class="group flex items-center gap-3 rounded-lg px-2 py-1.5 transition hover:bg-neutral-50 dark:hover:bg-white/[0.03]">
    <input type="checkbox" data-subtask-done @checked($subtask->is_done) @disabled(! ($canEdit ?? true)) aria-label="{{ __('app.subtasks.toggle') }}"
           class="size-4.5 shrink-0 rounded accent-brand-600">
    <input type="text" data-subtask-title value="{{ $subtask->title }}" maxlength="200" @readonly(! ($canEdit ?? true)) aria-label="{{ __('app.subtasks.title_field') }}"
           class="subtask-title min-w-0 flex-1 rounded border-0 bg-transparent px-1 py-0.5 text-sm text-neutral-800 focus:bg-white focus:ring-2 focus:ring-brand-500 dark:text-neutral-100 dark:focus:bg-white/5">
    @if ($canEdit ?? true)
    <button type="button" data-subtask-delete aria-label="{{ __('app.common.delete') }}"
            class="rounded p-1 text-neutral-400 opacity-0 transition hover:bg-red-50 hover:text-red-600 focus:opacity-100 group-hover:opacity-100 dark:hover:bg-red-500/10 dark:hover:text-red-400 [@media(hover:none)]:opacity-100">
        @include('partials.icon', ['name' => 'trash'])
    </button>
    @endif
</li>
