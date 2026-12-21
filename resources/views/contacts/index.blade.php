@extends('layouts.app')

@section('title', __('app.nav.contacts'))

@php($ui = \App\Support\Ui::class)

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ __('app.nav.contacts') }}</h1>
            <p class="mt-1 max-w-2xl text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.contacts.subtitle') }}</p>
        </div>
        <a href="{{ route('contacts.create') }}" class="{{ $ui::BTN_PRIMARY }}">
            @include('partials.icon', ['name' => 'plus'])
            {{ __('app.contacts.new') }}
        </a>
    </div>

    @if ($contacts->isEmpty())
        <div class="mt-8 rounded-2xl border-2 border-dashed border-neutral-300 bg-white/60 px-6 py-14 text-center dark:border-white/10 dark:bg-white/[0.02]">
            <div class="mx-auto flex w-fit -space-x-2">
                @foreach (['#6366f1', '#22c55e', '#f97316'] as $i => $color)
                    <span class="size-10 rounded-full ring-4 ring-white dark:ring-neutral-950" style="background-color: {{ $color }}; opacity: {{ 1 - $i * 0.2 }}"></span>
                @endforeach
            </div>
            <h2 class="mt-5 text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.contacts.empty_title') }}</h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.contacts.empty_body') }}</p>
            <a href="{{ route('contacts.create') }}" class="{{ $ui::BTN_PRIMARY }} mt-6">
                @include('partials.icon', ['name' => 'plus'])
                {{ __('app.contacts.new') }}
            </a>
        </div>
    @else
        <div class="mt-6 max-w-sm">
            <label class="relative block">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400">@include('partials.icon', ['name' => 'search'])</span>
                <input type="search" data-list-filter="contacts" placeholder="{{ __('app.contacts.search') }}" aria-label="{{ __('app.contacts.search') }}" class="{{ $ui::INPUT }} pl-9">
            </label>
        </div>

        <div id="contacts" class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
            @foreach ($contacts as $contact)
                <a href="{{ route('contacts.edit', $contact) }}" data-list-item="{{ Str::lower($contact->name.' '.$contact->email.' '.$contact->role) }}"
                   class="group flex items-start gap-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-neutral-200 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-brand-300 dark:bg-neutral-900 dark:ring-white/10 dark:hover:ring-brand-500/40">
                    @include('partials.avatar', ['name' => $contact->name, 'color' => $contact->color, 'class' => 'size-11', 'text' => 'text-sm'])
                    <div class="min-w-0 flex-1">
                        <h3 class="truncate font-semibold text-neutral-900 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-300">{{ $contact->name }}</h3>
                        @if ($contact->role)
                            <p class="truncate text-sm text-neutral-500 dark:text-neutral-400">{{ $contact->role }}</p>
                        @endif
                        <div class="mt-3 space-y-1 text-xs text-neutral-500 dark:text-neutral-400">
                            @if ($contact->email)
                                <p class="flex min-w-0 items-center gap-1.5">@include('partials.icon', ['name' => 'mail', 'class' => 'size-3.5']) <span class="truncate">{{ $contact->email }}</span></p>
                            @endif
                            @if ($contact->phone)
                                <p class="flex min-w-0 items-center gap-1.5">@include('partials.icon', ['name' => 'phone', 'class' => 'size-3.5']) <span class="truncate">{{ $contact->phone }}</span></p>
                            @endif
                        </div>
                        <span class="mt-3 inline-block rounded-md bg-neutral-100 px-2 py-0.5 text-xs font-medium text-neutral-600 dark:bg-white/5 dark:text-neutral-300" title="{{ __('app.contacts.open_tasks') }}">
                            {{ trans_choice('app.contacts.open_count', $contact->open_tasks_count, ['count' => $contact->open_tasks_count]) }}
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
        <p data-list-empty="contacts" class="hidden py-10 text-center text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.common.no_results') }}</p>
    @endif
@endsection
