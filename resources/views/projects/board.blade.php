@extends('layouts.app')

@section('title', $project->name)

@php
    $ui = \App\Support\Ui::class;
    $total = $project->statuses->sum(fn ($status) => $status->tasks->count());
    $assignees = $project->statuses->flatMap->tasks->flatMap->assignees->unique('id')->sortBy('name')->values();
    $hasUnassigned = $project->statuses->flatMap->tasks->contains(fn ($task) => $task->assignees->isEmpty());
    $isFavorite = $project->isFavoriteFor(auth()->user());
    $favoriteLabel = $isFavorite ? __('app.projects.unfavorite') : __('app.projects.favorite');
    $isOwner = $project->isOwnedBy(auth()->user());
@endphp

@section('breadcrumb')
    @include('partials.breadcrumb', ['items' => [[__('app.nav.projects'), route('projects.index')], [$project->name, null]]])
@endsection

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex min-w-0 items-center gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-lg text-sm font-bold" style="background-color: {{ $project->color }}; color: {{ \App\Support\Colors::contrast($project->color) }}">
                {{ $project->initials() }}
            </span>
            <div class="min-w-0">
                <h1 class="truncate text-xl font-bold tracking-tight text-neutral-900 dark:text-white sm:text-2xl">{{ $project->name }}</h1>
                <p class="text-xs font-medium text-neutral-500 dark:text-neutral-400">
                    {{ trans_choice('app.projects.tasks_count', $total, ['count' => $total]) }}
                    @if ($project->isArchived())
                        - <span class="text-amber-600 dark:text-amber-400">{{ __('app.projects.archived_badge') }}</span>
                    @endif
                    @unless ($canEdit)
                        - <span class="text-neutral-700 dark:text-neutral-200" title="{{ __('app.members.read_only_hint') }}">{{ __('app.members.read_only') }}</span>
                    @endunless
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            @if ($project->members->count() > 1 || ! $isOwner)
                <div class="relative" data-dropdown>
                    <button type="button" data-dropdown-trigger class="flex items-center -space-x-1.5 rounded-full p-0.5 transition hover:opacity-90" title="{{ __('app.members.title') }}" aria-label="{{ __('app.members.title') }}">
                        @foreach ($project->members->take(4) as $member)
                            @include('partials.avatar', ['name' => $member->name, 'photo' => $member->photoUrl(), 'guest' => $member->is_guest, 'class' => 'size-8', 'text' => 'text-[11px]', 'ring' => true])
                        @endforeach
                        @if ($project->members->count() > 4)
                            <span class="grid size-8 place-items-center rounded-full bg-neutral-200 text-[11px] font-semibold text-neutral-600 ring-2 ring-neutral-100 dark:bg-neutral-700 dark:text-neutral-200 dark:ring-neutral-950">+{{ $project->members->count() - 4 }}</span>
                        @endif
                    </button>
                    <div data-dropdown-menu class="{{ $ui::MENU }} right-0 w-72">
                        <p class="px-3.5 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">{{ trans_choice('app.members.count', $project->members->count(), ['count' => $project->members->count()]) }}</p>
                        <div class="max-h-72 overflow-y-auto">
                            @foreach ($project->members as $member)
                                <div class="flex items-center gap-2.5 px-3.5 py-2 text-sm">
                                    @include('partials.avatar', ['name' => $member->name, 'photo' => $member->photoUrl(), 'guest' => $member->is_guest, 'class' => 'size-7', 'text' => 'text-[10px]'])
                                    <span class="min-w-0 flex-1 truncate text-neutral-800 dark:text-neutral-200">{{ $member->name }}@if ($member->is(auth()->user())) <span class="text-neutral-500 dark:text-neutral-400">({{ __('app.members.you') }})</span>@endif</span>
                                    <span class="shrink-0 text-xs text-neutral-500 dark:text-neutral-400">{{ \App\Enums\ProjectRole::from($member->pivot->role)->label() }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="border-t border-neutral-100 dark:border-white/5">
                            @if ($canManage)
                                <a href="{{ route('projects.edit', $project) }}#members" class="{{ $ui::MENU_ITEM }}">
                                    @include('partials.icon', ['name' => 'users'])
                                    {{ __('app.members.manage') }}
                                </a>
                            @else
                                <form method="POST" action="{{ route('projects.leave', $project) }}"
                                      data-confirm="{{ __('app.members.leave_confirm', ['project' => $project->name]) }}" data-confirm-variant="danger" data-confirm-ok="{{ __('app.members.leave') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="{{ $ui::MENU_ITEM }} text-red-600 dark:text-red-400">
                                        @include('partials.icon', ['name' => 'logout'])
                                        {{ __('app.members.leave') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @elseif ($canManage && ! auth()->user()->is_guest)
                <a href="{{ route('projects.edit', $project) }}#members" class="{{ $ui::BTN_SECONDARY }} px-2.5" title="{{ __('app.members.manage') }}" aria-label="{{ __('app.members.manage') }}">
                    @include('partials.icon', ['name' => 'users'])
                </a>
            @endif
            <form method="POST" action="{{ route('projects.favorite', $project) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="{{ $ui::BTN_SECONDARY }} px-2.5 {{ $isFavorite ? 'text-amber-500 dark:text-amber-400' : '' }}" title="{{ $favoriteLabel }}" aria-label="{{ $favoriteLabel }}" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}">
                    @include('partials.star', ['filled' => $isFavorite])
                </button>
            </form>
            <a href="{{ route('projects.export', $project) }}" class="{{ $ui::BTN_SECONDARY }} px-2.5 max-sm:hidden" title="{{ __('app.transfer.export') }}" aria-label="{{ __('app.transfer.export') }}">
                @include('partials.icon', ['name' => 'download'])
            </a>
            @if ($canManage)
                <a href="{{ route('projects.edit', $project) }}" class="{{ $ui::BTN_SECONDARY }}">
                    @include('partials.icon', ['name' => 'cog'])
                    <span class="hidden sm:inline">{{ __('app.projects.settings') }}</span>
                </a>
            @endif
            @if ($canEdit)
                <button type="button" data-dialog-open="task-create" class="{{ $ui::BTN_PRIMARY }}">
                    @include('partials.icon', ['name' => 'plus'])
                    {{ __('app.tasks.create') }}
                </button>
            @endif
        </div>
    </div>

    <div data-board-filters class="mt-5 flex flex-wrap items-center gap-2">
        <label class="relative w-full sm:w-80">
            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400">@include('partials.icon', ['name' => 'search'])</span>
            <input type="search" data-filter-search placeholder="{{ __('app.board.search') }}" aria-label="{{ __('app.board.search') }}"
                   class="w-full rounded-lg border-0 bg-white py-2 pl-9 pr-3 text-sm ring-1 ring-inset ring-neutral-300 placeholder:text-neutral-400 focus:ring-2 focus:ring-brand-500 dark:bg-white/5 dark:text-white dark:ring-white/10">
        </label>

        @if ($assignees->isNotEmpty() || $hasUnassigned)
            <div class="flex items-center -space-x-1.5 pl-1">
                @foreach ($assignees as $contact)
                    <button type="button" data-filter-assignee="{{ $contact->id }}" aria-pressed="false" class="filter-avatar rounded-full transition hover:z-10 hover:-translate-y-0.5" title="{{ $contact->name }}">
                        @include('partials.avatar', ['name' => $contact->name, 'color' => $contact->color, 'photo' => $contact->photoUrl(), 'class' => 'size-8', 'text' => 'text-[11px]', 'ring' => true])
                    </button>
                @endforeach
                @if ($hasUnassigned)
                    <button type="button" data-filter-assignee="none" aria-pressed="false" class="filter-avatar rounded-full transition hover:z-10 hover:-translate-y-0.5" title="{{ __('app.tasks.unassigned') }}">
                        <span class="grid size-8 place-items-center rounded-full bg-neutral-200 text-neutral-500 ring-2 ring-neutral-100 dark:bg-neutral-700 dark:text-neutral-300 dark:ring-neutral-950">
                            @include('partials.icon', ['name' => 'user'])
                        </span>
                    </button>
                @endif
            </div>
        @endif

        @php
            $filterGroups = [
                'priority' => [__('app.tasks.priority'), collect(\App\Enums\Priority::cases())->map(fn ($c) => [$c->value, $c->label(), $c->color()])],
            ];
            $filterGroups['due'] = [__('app.board.due'), collect([
                ['overdue', __('app.board.due_overdue'), '#dc2626'],
                ['today', __('app.board.due_today'), '#f59e0b'],
                ['week', __('app.board.due_week'), '#0ea5e9'],
                ['none', __('app.board.due_none'), '#a3a3a3'],
            ])];
            if ($project->labels->isNotEmpty()) {
                $filterGroups['labels'] = [__('app.labels.title'), $project->labels->map(fn ($l) => [(string) $l->id, $l->name, $l->color])];
            }
        @endphp
        @foreach ($filterGroups as $group => [$groupLabel, $options])
            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-trigger data-filter-button="{{ $group }}"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-2 text-sm font-medium text-neutral-700 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:bg-white/5 dark:text-neutral-200 dark:ring-white/10 dark:hover:bg-white/10">
                    {{ $groupLabel }}
                    <span data-filter-count class="hidden rounded-full bg-brand-600 px-1.5 text-[11px] font-semibold text-white"></span>
                    @include('partials.icon', ['name' => 'chevron-down', 'class' => 'size-3.5', 'stroke' => 2])
                </button>
                <div data-dropdown-menu data-keep-open class="{{ $ui::MENU }} left-0 max-h-72 overflow-y-auto">
                    @foreach ($options as [$value, $text, $color])
                        <label class="{{ $ui::MENU_ITEM }} cursor-pointer">
                            <input type="checkbox" data-filter="{{ $group }}" value="{{ $value }}" class="size-4 rounded accent-brand-600">
                            @if ($group === 'priority')
                                @include('partials.priority-icon', ['priority' => \App\Enums\Priority::from($value)])
                            @else
                                <span class="size-2.5 shrink-0 rounded-full" style="background-color: {{ $color }}"></span>
                            @endif
                            <span class="truncate">{{ $text }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach

        <button type="button" data-filter-clear hidden class="{{ $ui::BTN_GHOST }}">
            @include('partials.icon', ['name' => 'x'])
            {{ __('app.board.clear_filters') }}
        </button>
    </div>

    <nav data-board-jump aria-label="{{ __('app.board.jump') }}" class="board-jump relative -mx-4 mt-4 flex gap-2 overflow-x-auto px-4 sm:hidden">
        @foreach ($project->statuses as $status)
            <button type="button" data-jump="{{ $status->id }}" aria-current="false"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-neutral-200/60 px-3 py-1.5 text-xs font-semibold text-neutral-600 transition dark:bg-white/5 dark:text-neutral-300">
                <span class="size-2 shrink-0 rounded-full" style="background-color: {{ $status->color }}"></span>
                <span class="max-w-32 truncate">{{ $status->name }}</span>
                <span data-jump-count class="tabular-nums opacity-60">{{ $status->tasks->count() }}</span>
            </button>
        @endforeach
    </nav>

    <div id="board" data-board data-project="{{ $project->id }}" data-today="{{ today()->toDateString() }}" data-week-end="{{ today()->addDays(7)->toDateString() }}" data-move-url="{{ route('projects.board.move', $project) }}"
         data-store-url="{{ route('projects.tasks.store', $project) }}" data-task-url="{{ url('projects/'.$project->id.'/tasks') }}"
         data-delete-confirm="{{ __('app.tasks.delete_confirm') }}" data-editable="{{ $canEdit ? 1 : 0 }}"
         data-sync-url="{{ route('projects.board.sync', $project) }}" data-since="{{ now()->getTimestamp() }}" data-structure="{{ $structure }}"
         class="board -mx-4 mt-3 flex items-start gap-3 sm:mt-4 overflow-x-auto px-4 pb-4 sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
        @foreach ($project->statuses as $status)
            <section data-column="{{ $status->id }}" data-wip="{{ $status->wip_limit }}" data-done="{{ $status->is_done ? 1 : 0 }}"
                     class="board-column flex min-w-54 max-w-96 flex-1 basis-0 flex-col rounded-xl bg-neutral-200/60 dark:bg-white/[0.04]" aria-label="{{ $status->name }}">
                <header class="flex items-center gap-2 px-3 pb-1.5 pt-3">
                    <span class="size-2.5 shrink-0 rounded-full" style="background-color: {{ $status->color }}"></span>
                    <h2 class="column-name min-w-0 truncate text-xs font-semibold uppercase tracking-wider text-neutral-600 dark:text-neutral-300" title="{{ $status->description ?: $status->name }}">{{ $status->name }}</h2>
                    <span data-column-count class="column-count rounded-full bg-neutral-300/60 px-2 py-0.5 text-[11px] font-semibold tabular-nums text-neutral-600 dark:bg-white/10 dark:text-neutral-300">
                        {{ $status->tasks->count() }}{{ $status->wip_limit ? ' / '.$status->wip_limit : '' }}
                    </span>
                    <button type="button" data-column-collapse class="column-collapse ml-auto rounded-md p-1 text-neutral-500 transition hover:bg-neutral-300/60 hover:text-neutral-800 dark:text-neutral-400 dark:hover:bg-white/10 dark:hover:text-white"
                            aria-label="{{ __('app.board.collapse') }}" title="{{ __('app.board.collapse') }}">
                        @include('partials.icon', ['name' => 'chevron-left', 'class' => 'size-4', 'stroke' => 2])
                    </button>
                </header>

                <div data-column-cards class="column-cards relative flex min-h-16 flex-1 flex-col gap-2 overflow-y-auto px-2 pb-2 pt-0.5">
                    @foreach ($status->tasks as $task)
                        @include('projects.partials.card', ['task' => $task, 'canEdit' => $canEdit])
                    @endforeach
                </div>

                @if ($canEdit)
                <div class="column-footer px-2 pb-2">
                    <form data-quick-add class="hidden">
                        <textarea name="title" rows="2" maxlength="200" required placeholder="{{ __('app.board.quick_add_placeholder') }}"
                                  class="block w-full resize-none rounded-lg border-0 bg-white px-3 py-2 text-sm shadow-sm ring-2 ring-brand-500 placeholder:text-neutral-400 focus:outline-none dark:bg-neutral-800 dark:text-white"></textarea>
                        <div class="mt-1.5 flex items-center gap-1.5">
                            <button type="submit" class="{{ $ui::BTN_PRIMARY }} px-3 py-1.5 text-xs">{{ __('app.board.quick_add_submit') }}</button>
                            <button type="button" data-quick-add-cancel class="{{ $ui::BTN_GHOST }} text-xs">{{ __('app.common.cancel') }}</button>
                        </div>
                    </form>
                    <button type="button" data-quick-add-open class="flex w-full items-center gap-1.5 rounded-lg px-2 py-1.5 text-sm font-medium text-neutral-600 transition hover:bg-neutral-300/50 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-white/5 dark:hover:text-white">
                        @include('partials.icon', ['name' => 'plus'])
                        {{ __('app.board.quick_add') }}
                    </button>
                </div>
                @endif
            </section>
        @endforeach

        @if ($canManage)
        <a href="{{ route('projects.edit', $project) }}" title="{{ __('app.statuses.add') }}" aria-label="{{ __('app.statuses.add') }}"
           class="grid size-11 shrink-0 place-items-center rounded-xl border-2 border-dashed border-neutral-300 text-neutral-500 transition hover:border-brand-400 hover:text-brand-600 dark:border-white/10 dark:text-neutral-400 dark:hover:border-brand-500/50 dark:hover:text-brand-400">
            @include('partials.icon', ['name' => 'plus', 'class' => 'size-5'])
        </a>
        @endif
    </div>

    <p data-board-empty class="hidden py-10 text-center text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.board.no_matches') }}</p>

    @if ($canEdit)
    {{-- Shared card menu: board.js places it next to the clicked card --}}
    <div id="card-menu" role="menu" class="fixed z-[60] hidden w-60 overflow-hidden rounded-lg border border-neutral-200 bg-white py-1 shadow-xl dark:border-white/10 dark:bg-neutral-900">
        <div data-card-view="main">
            <a data-card-open href="#" role="menuitem" class="{{ $ui::MENU_ITEM }}">
                @include('partials.icon', ['name' => 'link'])
                {{ __('app.board.open_task') }}
            </a>
            <p class="border-t border-neutral-100 px-3.5 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-neutral-500 dark:border-white/5 dark:text-neutral-400">{{ __('app.board.move_to') }}</p>
            @foreach ($project->statuses as $status)
                <button type="button" role="menuitem" data-card-move="{{ $status->id }}" class="{{ $ui::MENU_ITEM }}">
                    <span class="size-2.5 shrink-0 rounded-full" style="background-color: {{ $status->color }}"></span>
                    <span class="truncate">{{ $status->name }}</span>
                </button>
            @endforeach
            <div class="border-t border-neutral-100 dark:border-white/5">
                <button type="button" role="menuitem" aria-haspopup="menu" data-card-view-open="assign" class="{{ $ui::MENU_ITEM }}">
                    @include('partials.icon', ['name' => 'user'])
                    <span class="flex-1">{{ __('app.board.assign_to') }}</span>
                    <span data-card-assignees class="max-w-24 truncate text-xs text-neutral-400"></span>
                    @include('partials.icon', ['name' => 'chevron-right', 'class' => 'size-3.5 text-neutral-400'])
                </button>
            </div>
            <div class="border-t border-neutral-100 dark:border-white/5">
                <button type="button" role="menuitem" data-card-delete class="{{ $ui::MENU_ITEM }} text-red-600 dark:text-red-400">
                    @include('partials.icon', ['name' => 'trash'])
                    {{ __('app.common.delete') }}
                </button>
            </div>
        </div>

        <div data-card-view="assign" hidden>
            <button type="button" data-card-view-open="main"
                    class="-mt-1 flex w-full items-center gap-1.5 border-b border-neutral-100 px-3.5 py-2.5 text-[11px] font-semibold uppercase tracking-wider text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-900 dark:border-white/5 dark:text-neutral-400 dark:hover:bg-white/5 dark:hover:text-white">
                @include('partials.icon', ['name' => 'chevron-left', 'class' => 'size-3.5', 'stroke' => 2])
                {{ __('app.board.assign_to') }}
            </button>
            <div class="max-h-64 overflow-y-auto py-1">
                <button type="button" role="menuitemcheckbox" data-card-assign="" class="{{ $ui::MENU_ITEM }}">
                    <span class="grid size-5 shrink-0 place-items-center rounded-full bg-neutral-100 text-neutral-400 dark:bg-white/10">@include('partials.icon', ['name' => 'user', 'class' => 'size-3'])</span>
                    <span data-name class="truncate">{{ __('app.tasks.unassigned') }}</span>
                    <span data-check hidden class="ml-auto text-brand-600 dark:text-brand-400">@include('partials.icon', ['name' => 'check', 'stroke' => 2])</span>
                </button>
                @foreach ($contacts as $contact)
                    <button type="button" role="menuitemcheckbox" data-card-assign="{{ $contact->id }}" class="{{ $ui::MENU_ITEM }}">
                        @include('partials.avatar', ['name' => $contact->name, 'color' => $contact->color, 'photo' => $contact->photoUrl(), 'class' => 'size-5', 'text' => 'text-[9px]', 'title' => null, 'guest' => false])
                        <span data-name class="truncate">{{ $contact->name }}</span>
                        <span data-check hidden class="ml-auto text-brand-600 dark:text-brand-400">@include('partials.icon', ['name' => 'check', 'stroke' => 2])</span>
                    </button>
                @endforeach
                @if ($contacts->isEmpty())
                    <p class="px-3.5 py-2 text-xs text-neutral-500 dark:text-neutral-400">
                        {{ __('app.board.no_contacts') }}
                        <a href="{{ route('contacts.index', ['new' => 1]) }}" class="font-medium text-brand-600 hover:text-brand-500 dark:text-brand-400">{{ __('app.contacts.new') }}</a>
                    </p>
                @endif
            </div>
        </div>
    </div>

    @include('tasks.partials.create-dialog')
    @endif
@endsection

@push('scripts')
    <script defer src="{{ asset('js/board.js') }}?v={{ filemtime(public_path('js/board.js')) }}"></script>
@endpush
