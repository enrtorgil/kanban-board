@extends('layouts.app')

@section('title', $project->name.' - '.__('app.projects.settings'))

@php($ui = \App\Support\Ui::class)

@section('breadcrumb')
    @include('partials.breadcrumb', ['items' => [
        [__('app.nav.projects'), route('projects.index')],
        [$project->name, route('projects.show', $project)],
        [__('app.projects.settings'), null],
    ]])
@endsection

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ __('app.projects.settings') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ $project->name }}</p>
        </div>
        <a href="{{ route('projects.show', $project) }}" class="{{ $ui::BTN_SECONDARY }}">
            @include('partials.icon', ['name' => 'arrow-left'])
            {{ __('app.projects.back_to_board') }}
        </a>
    </div>

    <div class="mt-6 grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div class="space-y-6">
            <form method="POST" action="{{ route('projects.update', $project) }}" class="{{ $ui::CARD }} flex flex-col gap-5 sm:p-6">
                @csrf
                @method('PUT')
                <h2 class="text-base font-semibold text-neutral-900 dark:text-white">{{ __('app.projects.details') }}</h2>
                @include('projects.partials.form')
                <div class="flex justify-end">
                    <button type="submit" class="{{ $ui::BTN_PRIMARY }}">{{ __('app.common.save') }}</button>
                </div>
            </form>

            <section class="{{ $ui::CARD }} sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-neutral-900 dark:text-white">{{ __('app.statuses.title') }}</h2>
                        <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.statuses.hint') }}</p>
                    </div>
                    <button type="button" data-dialog-open="status-new" class="{{ $ui::BTN_SECONDARY }}">
                        @include('partials.icon', ['name' => 'plus'])
                        {{ __('app.statuses.add') }}
                    </button>
                </div>

                <ul data-sortable data-url="{{ route('projects.statuses.reorder', $project) }}" data-saved-text="{{ __('app.statuses.reordered') }}" class="mt-4 space-y-2">
                    @foreach ($project->statuses as $status)
                        <li data-sortable-item="{{ $status->id }}" class="sortable-row flex cursor-grab items-center gap-3 rounded-lg bg-neutral-50 px-3 py-2.5 ring-1 ring-neutral-200 dark:bg-white/[0.03] dark:ring-white/10">
                            <span data-sortable-handle class="cursor-grab touch-none text-neutral-400 hover:text-neutral-600 dark:text-neutral-500 dark:hover:text-neutral-300" title="{{ __('app.common.drag') }}">
                                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ \App\Support\Ui::ICONS['grip'] }}"/></svg>
                            </span>
                            <span class="size-3 shrink-0 rounded-full" style="background-color: {{ $status->color }}"></span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center gap-2">
                                    <span class="truncate text-sm font-medium text-neutral-900 dark:text-white">{{ $status->name }}</span>
                                    @if ($status->is_done)
                                        <span class="rounded bg-green-500/10 px-1.5 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-green-700 dark:text-green-300">{{ __('app.statuses.done_badge') }}</span>
                                    @endif
                                </span>
                                <span class="block truncate text-xs text-neutral-500 dark:text-neutral-400">
                                    {{ trans_choice('app.projects.tasks_count', $status->tasks_count, ['count' => $status->tasks_count]) }}
                                    @if ($status->wip_limit) - {{ __('app.statuses.wip_short', ['limit' => $status->wip_limit]) }} @endif
                                </span>
                            </span>
                            <button type="button" data-dialog-open="status-{{ $status->id }}" class="{{ $ui::BTN_GHOST }}" aria-label="{{ __('app.common.edit') }}">
                                @include('partials.icon', ['name' => 'pencil'])
                            </button>
                            @if ($project->statuses->count() > 1)
                                <button type="button" data-dialog-open="status-delete-{{ $status->id }}" class="{{ $ui::BTN_GHOST }} hover:text-red-600 dark:hover:text-red-400" aria-label="{{ __('app.common.delete') }}">
                                    @include('partials.icon', ['name' => 'trash'])
                                </button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <div class="space-y-6">
            @include('projects.partials.members')

            <section class="{{ $ui::CARD }} sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-neutral-900 dark:text-white">{{ __('app.labels.title') }}</h2>
                        <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.labels.hint') }}</p>
                    </div>
                    <button type="button" data-dialog-open="label-new" class="{{ $ui::BTN_SECONDARY }}">
                        @include('partials.icon', ['name' => 'plus'])
                        {{ __('app.labels.add') }}
                    </button>
                </div>

                @if ($project->labels->isEmpty())
                    <p class="mt-4 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.labels.empty') }}</p>
                @else
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($project->labels as $label)
                            <button type="button" data-dialog-open="label-{{ $label->id }}"
                                    class="label-chip inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold transition hover:opacity-80" style="--label: {{ $label->color }}">
                                {{ $label->name }}
                                <span class="font-normal opacity-70">{{ $label->tasks_count }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="{{ $ui::CARD }} sm:p-6">
                <h2 class="text-base font-semibold text-neutral-900 dark:text-white">{{ __('app.transfer.title') }}</h2>
                <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.transfer.export_body') }}</p>
                <a href="{{ route('projects.export', $project) }}" class="{{ $ui::BTN_SECONDARY }} mt-4">
                    @include('partials.icon', ['name' => 'download'])
                    {{ __('app.transfer.export') }}
                </a>
            </section>

            <section class="{{ $ui::CARD }} ring-red-200 sm:p-6 dark:ring-red-500/20">
                <h2 class="text-base font-semibold text-red-700 dark:text-red-400">{{ __('app.projects.danger_zone') }}</h2>

                <div class="mt-4 flex flex-col gap-4">
                    <form method="POST" action="{{ route('projects.archive', $project) }}" class="flex flex-wrap items-center justify-between gap-3">
                        @csrf
                        @method('PATCH')
                        <p class="min-w-0 flex-1 text-sm text-neutral-600 dark:text-neutral-400">
                            {{ $project->isArchived() ? __('app.projects.restore_body') : __('app.projects.archive_body') }}
                        </p>
                        <button type="submit" class="{{ $ui::BTN_SECONDARY }}">
                            @include('partials.icon', ['name' => 'archive'])
                            {{ $project->isArchived() ? __('app.projects.restore') : __('app.projects.archive') }}
                        </button>
                    </form>

                    <form method="POST" action="{{ route('projects.destroy', $project) }}" class="flex flex-wrap items-center justify-between gap-3 border-t border-neutral-100 pt-4 dark:border-white/5"
                          data-confirm="{{ __('app.projects.delete_confirm', ['name' => $project->name]) }}" data-confirm-variant="danger" data-confirm-ok="{{ __('app.common.delete') }}">
                        @csrf
                        @method('DELETE')
                        <p class="min-w-0 flex-1 text-sm text-neutral-600 dark:text-neutral-400">{{ __('app.projects.delete_body') }}</p>
                        <button type="submit" class="{{ $ui::BTN_DANGER }}">
                            @include('partials.icon', ['name' => 'trash'])
                            {{ __('app.projects.delete') }}
                        </button>
                    </form>
                </div>
            </section>
        </div>
    </div>

    @include('projects.partials.status-dialog', ['status' => new \App\Models\Status(['color' => \App\Support\Colors::random()]), 'dialogId' => 'status-new'])
    @foreach ($project->statuses as $status)
        @include('projects.partials.status-dialog', ['status' => $status, 'dialogId' => 'status-'.$status->id])

        @if ($project->statuses->count() > 1)
            <dialog id="status-delete-{{ $status->id }}" class="{{ $ui::DIALOG }} max-w-md">
                <form method="POST" action="{{ route('projects.statuses.destroy', [$project, $status]) }}" class="p-5">
                    @csrf
                    @method('DELETE')
                    <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.statuses.delete_title', ['name' => $status->name]) }}</h2>
                    <p class="mt-1.5 text-sm text-neutral-500 dark:text-neutral-400">{{ trans_choice('app.statuses.delete_body', $status->tasks_count, ['count' => $status->tasks_count]) }}</p>
                    <label for="move-to-{{ $status->id }}" class="{{ $ui::LABEL }} mt-4">{{ __('app.statuses.move_to') }}</label>
                    <select id="move-to-{{ $status->id }}" name="move_to" class="{{ $ui::INPUT }}">
                        @foreach ($project->statuses->where('id', '!=', $status->id) as $other)
                            <option value="{{ $other->id }}">{{ $other->name }}</option>
                        @endforeach
                    </select>
                    <div class="mt-5 flex justify-end gap-2">
                        <button type="button" data-dialog-close class="{{ $ui::BTN_SECONDARY }}">{{ __('app.common.cancel') }}</button>
                        <button type="submit" class="{{ $ui::BTN_DANGER }}">{{ __('app.statuses.delete') }}</button>
                    </div>
                </form>
            </dialog>
        @endif
    @endforeach

    @include('projects.partials.label-dialog', ['label' => new \App\Models\Label(['color' => \App\Support\Colors::random()]), 'dialogId' => 'label-new'])
    @foreach ($project->labels as $label)
        @include('projects.partials.label-dialog', ['label' => $label, 'dialogId' => 'label-'.$label->id])
    @endforeach
@endsection

@push('scripts')
    <script defer src="{{ asset('js/sortable.js') }}?v={{ filemtime(public_path('js/sortable.js')) }}"></script>
@endpush
