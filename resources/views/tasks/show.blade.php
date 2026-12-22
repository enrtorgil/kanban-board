@extends('layouts.app')

@section('title', $task->key().' '.$task->title)

@php
    $ui = \App\Support\Ui::class;
    $done = $task->subtasks->where('is_done', true)->count();
    $selectedLabels = $task->labels->pluck('id')->all();
    $me = auth()->user();
@endphp

@section('breadcrumb')
    @include('partials.breadcrumb', ['items' => [
        [__('app.nav.projects'), route('projects.index')],
        [$project->name, route('projects.show', $project)],
        [$task->key(), null],
    ]])
@endsection

@section('content')
    <div data-task-stale hidden role="status" class="mb-4 flex flex-wrap items-center gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-100 dark:ring-amber-500/25">
        @include('partials.icon', ['name' => 'info', 'class' => 'size-5 shrink-0'])
        <p class="min-w-0 flex-1">{{ __('app.tasks.stale') }}</p>
        <button type="button" data-task-reload class="{{ $ui::BTN_SECONDARY }} py-1.5">
            @include('partials.icon', ['name' => 'refresh'])
            {{ __('app.tasks.reload') }}
        </button>
    </div>

    <div data-task data-url="{{ route('projects.tasks.update', [$project, $task]) }}" data-saved-text="{{ __('app.tasks.saved') }}"
         data-version="{{ $task->version }}" data-version-url="{{ route('projects.tasks.version', [$project, $task]) }}"
         class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">

        <div class="min-w-0 space-y-6">
            <div>
                <div class="flex items-center gap-2 text-sm text-neutral-500 dark:text-neutral-400">
                    <span class="font-semibold text-brand-600 dark:text-brand-400">{{ $task->key() }}</span>
                </div>
                <textarea data-task-title rows="1" maxlength="200" data-autosize @readonly(! $canEdit) aria-label="{{ __('app.tasks.title_field') }}"
                          class="task-title mt-2 block w-full resize-none rounded-lg border-0 bg-transparent px-2 py-1 -mx-2 text-2xl font-bold leading-tight tracking-tight text-neutral-900 hover:bg-neutral-200/50 focus:bg-white focus:ring-2 focus:ring-brand-500 dark:text-white dark:hover:bg-white/5 dark:focus:bg-white/5">{{ $task->title }}</textarea>
            </div>

            <section class="{{ $ui::CARD }} sm:p-6" data-description>
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-sm font-semibold text-neutral-900 dark:text-white">{{ __('app.tasks.description') }}</h2>
                    @if ($canEdit)
                        <button type="button" data-description-edit class="{{ $ui::BTN_GHOST }}">
                            @include('partials.icon', ['name' => 'pencil'])
                            {{ __('app.common.edit') }}
                        </button>
                    @endif
                </div>
                <div data-description-view class="mt-3">
                    @if (filled($task->description))
                        <div class="prose-md">{{ \App\Support\Markdown::render($task->description) }}</div>
                    @elseif (! $canEdit)
                        <p class="text-sm text-neutral-500 dark:text-neutral-400">-</p>
                    @else
                        <button type="button" data-description-edit class="w-full rounded-lg border border-dashed border-neutral-300 px-4 py-6 text-left text-sm text-neutral-500 transition hover:border-brand-400 hover:text-brand-600 dark:border-white/10 dark:text-neutral-400 dark:hover:border-brand-500/50 dark:hover:text-brand-400">
                            {{ __('app.tasks.description_empty') }}
                        </button>
                    @endif
                </div>
                <form data-description-form method="POST" action="{{ route('projects.tasks.update', [$project, $task]) }}" class="mt-3 hidden" @if ($errors->has('description') || old('description') !== null) data-open @endif>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="version" value="{{ $task->version }}">
                    <textarea name="description" rows="8" maxlength="20000" data-autosize class="{{ $ui::INPUT }} font-mono text-[13px] leading-relaxed">{{ old('description', $task->description) }}</textarea>
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.tasks.markdown_hint') }}</p>
                        <div class="flex gap-2">
                            <button type="button" data-description-cancel class="{{ $ui::BTN_SECONDARY }}">{{ __('app.common.cancel') }}</button>
                            <button type="submit" class="{{ $ui::BTN_PRIMARY }}">{{ __('app.common.save') }}</button>
                        </div>
                    </div>
                </form>
            </section>

            <section class="{{ $ui::CARD }} sm:p-6" data-subtasks data-store-url="{{ route('projects.subtasks.store', [$project, $task]) }}">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-sm font-semibold text-neutral-900 dark:text-white">{{ __('app.subtasks.title') }}</h2>
                    <span data-subtasks-count class="text-xs font-medium tabular-nums text-neutral-500 dark:text-neutral-400">{{ $done }}/{{ $task->subtasks->count() }}</span>
                </div>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-neutral-100 dark:bg-white/10">
                    <div data-subtasks-bar class="progress-bar h-full rounded-full bg-green-500" style="width: {{ $task->subtasks->count() ? round($done / $task->subtasks->count() * 100) : 0 }}%"></div>
                </div>
                <ul data-subtasks-list class="-mx-2 mt-3 space-y-0.5">
                    @foreach ($task->subtasks as $subtask)
                        @include('tasks.partials.subtask', ['canEdit' => $canEdit])
                    @endforeach
                </ul>
                @if ($canEdit)
                <form data-subtasks-form class="mt-2 flex gap-2">
                    <input type="text" name="title" required maxlength="200" placeholder="{{ __('app.subtasks.add_placeholder') }}" class="{{ $ui::INPUT }}">
                    <button type="submit" class="{{ $ui::BTN_SECONDARY }}">
                        @include('partials.icon', ['name' => 'plus'])
                        <span class="hidden sm:inline">{{ __('app.subtasks.add') }}</span>
                    </button>
                </form>
                @endif
            </section>

            <section class="{{ $ui::CARD }} sm:p-6" data-tabs id="comments">
                <div role="tablist" class="flex gap-5 border-b border-neutral-100 dark:border-white/5">
                    <button type="button" role="tab" data-tab="comments" aria-selected="true" data-active class="tab-btn -mb-px border-b-2 pb-2.5 text-sm font-semibold">
                        {{ __('app.comments.title') }} <span class="ml-1 font-normal text-neutral-400">{{ $task->comments->count() }}</span>
                    </button>
                    <button type="button" role="tab" data-tab="history" aria-selected="false" class="tab-btn -mb-px border-b-2 pb-2.5 text-sm font-semibold">
                        {{ __('app.activity.title') }}
                    </button>
                </div>

                <div data-tab-panel="comments" class="mt-5 space-y-5">
                    @if ($canEdit)
                    <form method="POST" action="{{ route('projects.comments.store', [$project, $task]) }}" class="flex gap-3">
                        @csrf
                        @include('partials.avatar', ['name' => $me->name, 'photo' => $me->photoUrl(), 'guest' => $me->is_guest, 'class' => 'size-8'])
                        <div class="min-w-0 flex-1">
                            <textarea name="body" rows="2" required maxlength="10000" data-autosize placeholder="{{ __('app.comments.placeholder') }}" class="{{ $ui::INPUT }}">{{ old('body') }}</textarea>
                            <div class="mt-2 flex items-center justify-between gap-2">
                                <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.tasks.markdown_hint') }}</p>
                                <button type="submit" class="{{ $ui::BTN_PRIMARY }} py-1.5">{{ __('app.comments.add') }}</button>
                            </div>
                        </div>
                    </form>
                    @endif

                    @foreach ($task->comments as $comment)
                        <article id="comment-{{ $comment->id }}" data-comment class="flex gap-3">
                            @include('partials.avatar', ['name' => $comment->user?->name ?? '?', 'photo' => $comment->user?->photoUrl(), 'guest' => (bool) $comment->user?->is_guest, 'class' => 'size-8'])
                            @php
                                $mine = $comment->user_id === $me->id;
                            @endphp
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-baseline gap-x-2">
                                    <span class="text-sm font-semibold text-neutral-900 dark:text-white">{{ $comment->user?->name ?? __('app.comments.unknown_author') }}</span>
                                    <time datetime="{{ $comment->created_at->toIso8601String() }}" title="{{ $comment->created_at->isoFormat('lll') }}" class="text-xs text-neutral-500 dark:text-neutral-400">{{ $comment->created_at->diffForHumans() }}</time>
                                    @if ($comment->updated_at->gt($comment->created_at->addSecond()))
                                        <span class="text-xs text-neutral-400">({{ __('app.comments.edited') }})</span>
                                    @endif
                                </div>
                                <div data-comment-view>
                                    <div class="prose-md mt-1">{{ \App\Support\Markdown::render($comment->body) }}</div>
                                    @if ($canEdit && ($mine || $canManage))
                                    <div class="mt-1 flex gap-3 text-xs font-medium text-neutral-500 dark:text-neutral-400">
                                        @if ($mine)
                                            <button type="button" data-comment-edit class="hover:text-neutral-900 dark:hover:text-white">{{ __('app.common.edit') }}</button>
                                        @endif
                                        <form method="POST" action="{{ route('projects.comments.destroy', [$project, $task, $comment]) }}"
                                              data-confirm="{{ __('app.comments.delete_confirm') }}" data-confirm-variant="danger" data-confirm-ok="{{ __('app.common.delete') }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="hover:text-red-600 dark:hover:text-red-400">{{ __('app.common.delete') }}</button>
                                        </form>
                                    </div>
                                    @endif
                                </div>
                                <form data-comment-form method="POST" action="{{ route('projects.comments.update', [$project, $task, $comment]) }}" class="mt-1 hidden">
                                    @csrf
                                    @method('PUT')
                                    <textarea name="body" rows="3" required maxlength="10000" data-autosize class="{{ $ui::INPUT }}">{{ $comment->body }}</textarea>
                                    <div class="mt-2 flex justify-end gap-2">
                                        <button type="button" data-comment-cancel class="{{ $ui::BTN_SECONDARY }} py-1.5">{{ __('app.common.cancel') }}</button>
                                        <button type="submit" class="{{ $ui::BTN_PRIMARY }} py-1.5">{{ __('app.common.save') }}</button>
                                    </div>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                <ol data-tab-panel="history" class="mt-5 hidden space-y-4">
                    @foreach ($task->activities as $activity)
                        <li class="flex gap-3 text-sm">
                            @include('partials.avatar', ['name' => $activity->user?->name ?? '?', 'photo' => $activity->user?->photoUrl(), 'guest' => (bool) $activity->user?->is_guest, 'class' => 'size-7', 'text' => 'text-[10px]'])
                            <div class="min-w-0 flex-1">
                                <p class="text-neutral-700 dark:text-neutral-300">
                                    <span class="font-semibold text-neutral-900 dark:text-white">{{ $activity->user?->name ?? __('app.comments.unknown_author') }}</span>
                                    {{ __('app.activity.events.'.$activity->event) }}
                                </p>
                                @if ($activity->hasValues())
                                    <p class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                        <span class="rounded bg-neutral-100 px-1.5 py-0.5 text-neutral-600 line-through decoration-neutral-400 dark:bg-white/5 dark:text-neutral-400">{{ $activity->display($activity->old_value) }}</span>
                                        @include('partials.icon', ['name' => 'chevron-right', 'class' => 'size-3 text-neutral-400'])
                                        <span class="rounded bg-brand-500/10 px-1.5 py-0.5 font-medium text-brand-700 dark:text-brand-300">{{ $activity->display($activity->new_value) }}</span>
                                    </p>
                                @endif
                                <time datetime="{{ $activity->created_at->toIso8601String() }}" title="{{ $activity->created_at->isoFormat('lll') }}" class="mt-0.5 block text-xs text-neutral-500 dark:text-neutral-400">{{ $activity->created_at->diffForHumans() }}</time>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        <aside class="space-y-4 xl:sticky xl:top-6">
            <div class="{{ $ui::CARD }}">
                <label for="field-status" class="sr-only">{{ __('app.tasks.status') }}</label>
                <select id="field-status" data-task-field="status_id" data-searchable @disabled(! $canEdit) class="{{ $ui::INPUT }}">
                    @foreach ($project->statuses as $status)
                        <option value="{{ $status->id }}" data-dot="{{ $status->color }}" @selected($task->status_id === $status->id)>{{ $status->name }}</option>
                    @endforeach
                </select>

                <dl class="mt-5 space-y-4 text-sm">
                    <div class="grid grid-cols-[7rem_minmax(0,1fr)] items-center gap-3">
                        <dt><label for="field-assignees" class="text-neutral-500 dark:text-neutral-400">{{ __('app.tasks.assignee') }}</label></dt>
                        <dd>
                            <select id="field-assignees" multiple data-task-assignees data-searchable @disabled(! $canEdit) data-placeholder="{{ __('app.tasks.unassigned') }}" class="{{ $ui::INPUT }}">
                                @foreach ($contacts as $contact)
                                    <option value="{{ $contact->id }}" data-icon="{{ view('partials.avatar', ['name' => $contact->name, 'color' => $contact->color, 'photo' => $contact->photoUrl(), 'class' => 'size-5', 'text' => 'text-[9px]'])->render() }}" @selected($task->assignees->contains($contact))>{{ $contact->name }}</option>
                                @endforeach
                            </select>
                        </dd>
                    </div>
                    <div class="grid grid-cols-[7rem_minmax(0,1fr)] items-center gap-3">
                        <dt><label for="field-priority" class="text-neutral-500 dark:text-neutral-400">{{ __('app.tasks.priority') }}</label></dt>
                        <dd>
                            <select id="field-priority" data-task-field="priority" data-searchable @disabled(! $canEdit) class="{{ $ui::INPUT }}">
                                @foreach (\App\Enums\Priority::cases() as $priority)
                                    <option value="{{ $priority->value }}" data-icon="{{ view('partials.priority-icon', ['priority' => $priority])->render() }}" @selected($task->priority === $priority)>{{ $priority->label() }}</option>
                                @endforeach
                            </select>
                        </dd>
                    </div>
                    <div class="grid grid-cols-[7rem_minmax(0,1fr)] items-start gap-3">
                        <dt class="pt-1.5 text-neutral-500 dark:text-neutral-400">{{ __('app.labels.title') }}</dt>
                        <dd class="relative" data-dropdown>
                            <button type="button" data-dropdown-trigger @disabled(! $canEdit) class="flex min-h-9 w-full flex-wrap items-center gap-1 rounded-lg px-2 py-1.5 text-left ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:ring-white/10 dark:hover:bg-white/5">
                                <span data-label-chips class="flex flex-wrap gap-1">
                                    @foreach ($task->labels as $label)
                                        <span class="label-chip rounded px-1.5 py-0.5 text-[11px] font-semibold" style="--label: {{ $label->color }}">{{ $label->name }}</span>
                                    @endforeach
                                </span>
                                <span data-label-empty class="text-neutral-400 {{ $task->labels->isNotEmpty() ? 'hidden' : '' }}">{{ __('app.labels.none') }}</span>
                            </button>
                            <div data-dropdown-menu data-keep-open class="{{ $ui::MENU }} right-0 max-h-72 w-full overflow-y-auto">
                                @forelse ($project->labels as $label)
                                    <label class="{{ $ui::MENU_ITEM }} cursor-pointer">
                                        <input type="checkbox" data-task-label value="{{ $label->id }}" data-name="{{ $label->name }}" data-color="{{ $label->color }}" @checked(in_array($label->id, $selectedLabels, true))
                                               class="size-4 rounded accent-brand-600">
                                        <span class="label-chip rounded px-1.5 py-0.5 text-[11px] font-semibold" style="--label: {{ $label->color }}">{{ $label->name }}</span>
                                    </label>
                                @empty
                                    <p class="px-3.5 py-2 text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.labels.empty') }}</p>
                                @endforelse
                                @if ($canManage)
                                    <a href="{{ route('projects.edit', $project) }}" class="{{ $ui::MENU_ITEM }} border-t border-neutral-100 text-xs dark:border-white/5">
                                        @include('partials.icon', ['name' => 'cog'])
                                        {{ __('app.labels.manage') }}
                                    </a>
                                @endif
                            </div>
                        </dd>
                    </div>
                    <div class="grid grid-cols-[7rem_minmax(0,1fr)] items-center gap-3">
                        <dt><label for="field-start" class="text-neutral-500 dark:text-neutral-400">{{ __('app.tasks.start_on') }}</label></dt>
                        <dd><input id="field-start" type="date" data-task-field="start_on" @disabled(! $canEdit) value="{{ $task->start_on?->format('Y-m-d') }}" class="{{ $ui::INPUT }}"></dd>
                    </div>
                    <div class="grid grid-cols-[7rem_minmax(0,1fr)] items-center gap-3">
                        <dt><label for="field-due" class="text-neutral-500 dark:text-neutral-400">{{ __('app.tasks.due_on') }}</label></dt>
                        <dd><input id="field-due" type="date" data-task-field="due_on" @disabled(! $canEdit) value="{{ $task->due_on?->format('Y-m-d') }}" class="{{ $ui::INPUT }} {{ $task->isOverdue() ? 'text-red-600 ring-red-300 dark:text-red-400 dark:ring-red-500/40' : '' }}"></dd>
                    </div>
                    <div class="grid grid-cols-[7rem_minmax(0,1fr)] items-center gap-3">
                        <dt><label for="field-estimate" class="text-neutral-500 dark:text-neutral-400">{{ __('app.tasks.estimate') }}</label></dt>
                        <dd><input id="field-estimate" type="number" min="0" max="999" data-task-field="estimate" @disabled(! $canEdit) value="{{ $task->estimate }}" placeholder="{{ __('app.tasks.estimate_hint') }}" class="{{ $ui::INPUT }}"></dd>
                    </div>
                </dl>
            </div>

            <div class="space-y-1 px-1 text-xs text-neutral-500 dark:text-neutral-400">
                <p>{{ __('app.tasks.created_meta', ['date' => $task->created_at->isoFormat('lll'), 'name' => $task->creator?->name ?? '-']) }}</p>
                <p>{{ __('app.tasks.updated_meta', ['date' => $task->updated_at->diffForHumans()]) }}</p>
                @if ($task->completed_at)
                    <p>{{ __('app.tasks.completed_meta', ['date' => $task->completed_at->isoFormat('lll')]) }}</p>
                @endif
            </div>

            <div class="@container">
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('projects.show', $project) }}" class="{{ $ui::BTN_SECONDARY }} @max-md:flex-1">
                        @include('partials.icon', ['name' => 'arrow-left'])
                        {{ __('app.projects.back_to_board') }}
                    </a>
                    @if ($canEdit)
                    <form method="POST" action="{{ route('projects.tasks.destroy', [$project, $task]) }}" class="flex @max-md:flex-1"
                          data-confirm="{{ __('app.tasks.delete_confirm') }}" data-confirm-variant="danger" data-confirm-ok="{{ __('app.common.delete') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="{{ $ui::BTN_SECONDARY }} flex-1 text-red-600 hover:text-red-700 dark:text-red-400">
                            @include('partials.icon', ['name' => 'trash'])
                            {{ __('app.common.delete') }}
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </aside>
    </div>
@endsection

@push('scripts')
    <script defer src="{{ asset('js/task.js') }}?v={{ filemtime(public_path('js/task.js')) }}"></script>
@endpush
