@extends('layouts.app')

@section('title', $contact->name)

@php($ui = \App\Support\Ui::class)

@section('breadcrumb')
    @include('partials.breadcrumb', ['items' => [[__('app.nav.contacts'), route('contacts.index')], [$contact->name, null]]])
@endsection

@section('content')
    <div class="flex items-center gap-4">
        @include('partials.avatar', ['name' => $contact->name, 'color' => $contact->color, 'photo' => $contact->photoUrl(), 'class' => 'size-14', 'text' => 'text-lg'])
        <div class="min-w-0">
            <h1 class="truncate text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ $contact->name }}</h1>
            @if ($contact->role)
                <p class="text-sm text-neutral-500 dark:text-neutral-400">{{ $contact->role }}</p>
            @endif
        </div>
    </div>

    <div class="mt-6 grid items-start gap-6 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <form method="POST" action="{{ route('contacts.update', $contact) }}" enctype="multipart/form-data" class="{{ $ui::CARD }} flex flex-col gap-5 sm:p-6">
            @csrf
            @method('PUT')
            @include('contacts.partials.form')
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-neutral-100 pt-5 dark:border-white/5">
                <button type="submit" form="contact-delete" class="{{ $ui::BTN_GHOST }} text-red-600 hover:bg-red-50 hover:text-red-700 dark:text-red-400 dark:hover:bg-red-500/10">
                    @include('partials.icon', ['name' => 'trash'])
                    {{ __('app.common.delete') }}
                </button>
                <div class="flex gap-2">
                    <a href="{{ route('contacts.index') }}" class="{{ $ui::BTN_SECONDARY }}">{{ __('app.common.cancel') }}</a>
                    <button type="submit" class="{{ $ui::BTN_PRIMARY }}">{{ __('app.common.save') }}</button>
                </div>
            </div>
        </form>

        <section class="{{ $ui::PANEL }}">
            <h2 class="border-b border-neutral-100 px-5 py-3.5 text-base font-semibold text-neutral-900 dark:border-white/5 dark:text-white">
                {{ __('app.contacts.open_tasks') }} <span class="ml-1 font-normal text-neutral-400">{{ $contact->tasks->count() }}</span>
            </h2>
            @forelse ($contact->tasks as $task)
                <a href="{{ route('projects.tasks.show', [$task->project, $task]) }}" class="flex items-center gap-3 border-b border-neutral-100 px-5 py-3 transition last:border-0 hover:bg-neutral-50 dark:border-white/5 dark:hover:bg-white/5">
                    @include('partials.type-icon', ['type' => $task->type])
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium text-neutral-800 dark:text-neutral-100">{{ $task->title }}</span>
                        <span class="flex items-center gap-1.5 truncate text-xs text-neutral-500 dark:text-neutral-400">
                            {{ $task->project->key }}-{{ $task->number }}
                            <span class="size-1.5 rounded-full" style="background-color: {{ $task->status->color }}"></span>
                            {{ $task->status->name }}
                        </span>
                    </span>
                    @include('partials.priority-icon', ['priority' => $task->priority])
                    @if ($task->due_on)
                        <span class="shrink-0 rounded-md px-2 py-0.5 text-xs font-medium {{ $task->isOverdue() ? 'bg-red-500/10 text-red-700 dark:text-red-300' : 'bg-neutral-100 text-neutral-600 dark:bg-white/5 dark:text-neutral-300' }}">
                            {{ $task->due_on->isoFormat('D MMM') }}
                        </span>
                    @endif
                </a>
            @empty
                <p class="px-5 py-6 text-center text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.contacts.no_open_tasks') }}</p>
            @endforelse
        </section>
    </div>

    <form id="contact-delete" method="POST" action="{{ route('contacts.destroy', $contact) }}"
          data-confirm="{{ __('app.contacts.delete_confirm', ['name' => $contact->name]) }}" data-confirm-variant="danger" data-confirm-ok="{{ __('app.common.delete') }}">
        @csrf
        @method('DELETE')
    </form>
@endsection
