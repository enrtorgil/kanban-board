@extends('layouts.app')

@section('title', __('app.nav.contacts'))

@php($ui = \App\Support\Ui::class)
@php($maxOpen = max(1, $contacts->max('open_tasks_count')))

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ __('app.nav.contacts') }}</h1>
            <p class="mt-1 max-w-2xl text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.contacts.subtitle') }}</p>
        </div>
        <button type="button" data-dialog-open="contact-create" class="{{ $ui::BTN_PRIMARY }}">
            @include('partials.icon', ['name' => 'plus'])
            {{ __('app.contacts.new') }}
        </button>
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
            <button type="button" data-dialog-open="contact-create" class="{{ $ui::BTN_PRIMARY }} mt-6">
                @include('partials.icon', ['name' => 'plus'])
                {{ __('app.contacts.new') }}
            </button>
        </div>
    @else
        <div class="{{ $ui::PANEL }} mt-6 overflow-hidden" data-datatable
             data-info="{{ __('app.datatable.info') }}" data-prev="{{ __('app.datatable.prev') }}" data-next="{{ __('app.datatable.next') }}">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-neutral-100 px-4 py-3 dark:border-white/5">
                <label class="relative block w-full sm:max-w-xs">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400">@include('partials.icon', ['name' => 'search'])</span>
                    <input type="search" data-datatable-search placeholder="{{ __('app.contacts.search') }}" aria-label="{{ __('app.contacts.search') }}" class="{{ $ui::INPUT }} pl-9">
                </label>
                <label class="flex items-center gap-2 text-sm text-neutral-500 dark:text-neutral-400">
                    {{ __('app.datatable.per_page') }}
                    <span class="w-20">
                        <select data-datatable-size class="{{ $ui::INPUT }}">
                            @foreach ([10, 25, 50, 100] as $size)
                                <option value="{{ $size }}">{{ $size }}</option>
                            @endforeach
                        </select>
                    </span>
                </label>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-neutral-200 bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:border-white/10 dark:bg-white/[0.03] dark:text-neutral-400">
                        <tr>
                            <th class="px-3 py-3 sm:px-5" aria-sort="ascending">@include('partials.sort-header', ['label' => __('app.contacts.name')])</th>
                            <th class="hidden px-3 py-3 sm:px-5 md:table-cell">@include('partials.sort-header', ['label' => __('app.contacts.role')])</th>
                            <th class="hidden px-3 py-3 sm:px-5 lg:table-cell">@include('partials.sort-header', ['label' => __('app.contacts.email')])</th>
                            <th class="hidden px-3 py-3 sm:px-5 xl:table-cell">{{ __('app.contacts.phone') }}</th>
                            <th class="px-3 py-3 sm:px-5 text-right">@include('partials.sort-header', ['label' => __('app.contacts.open_tasks')])</th>
                            <th class="w-px px-3 py-3 sm:px-5"><span class="sr-only">{{ __('app.common.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-white/5">
                        @foreach ($contacts as $contact)
                            <tr data-search="{{ Str::lower($contact->name.' '.$contact->role.' '.$contact->email.' '.$contact->phone) }}" class="transition hover:bg-neutral-50 dark:hover:bg-white/[0.03]">
                                <td class="px-3 py-3 sm:px-5" data-value="{{ $contact->name }}">
                                    <div class="flex items-center gap-3">
                                        @include('partials.avatar', ['name' => $contact->name, 'color' => $contact->color, 'photo' => $contact->photoUrl(), 'class' => 'size-9', 'text' => 'text-xs'])
                                        <div class="min-w-0">
                                            <span class="flex items-center gap-1.5">
                                                <a href="{{ route('contacts.edit', $contact) }}" class="truncate font-medium text-neutral-900 hover:text-brand-600 dark:text-white dark:hover:text-brand-400">{{ $contact->name }}</a>
                                                @if ($contact->member_id)
                                                    <span class="shrink-0 rounded bg-brand-500/10 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-brand-700 dark:text-brand-300" title="{{ __('app.contacts.member_hint') }}">{{ __('app.contacts.member') }}</span>
                                                @endif
                                            </span>
                                            @if ($contact->role)
                                                <p class="truncate text-xs text-neutral-500 md:hidden dark:text-neutral-400">{{ $contact->role }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="hidden px-3 py-3 sm:px-5 text-neutral-600 md:table-cell dark:text-neutral-300" data-value="{{ $contact->role }}">{{ $contact->role ?: '-' }}</td>
                                <td class="hidden px-3 py-3 sm:px-5 lg:table-cell" data-value="{{ $contact->email }}">
                                    @if ($contact->email)
                                        <a href="mailto:{{ $contact->email }}" class="text-neutral-600 hover:text-brand-600 dark:text-neutral-300 dark:hover:text-brand-400">{{ $contact->email }}</a>
                                    @else
                                        <span class="text-neutral-400">-</span>
                                    @endif
                                </td>
                                <td class="hidden whitespace-nowrap px-3 py-3 sm:px-5 tabular-nums xl:table-cell">
                                    @if ($contact->phone)
                                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact->phone) }}" class="text-neutral-600 hover:text-brand-600 dark:text-neutral-300 dark:hover:text-brand-400">{{ $contact->phone }}</a>
                                    @else
                                        <span class="text-neutral-400">-</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 sm:px-5" data-value="{{ $contact->open_tasks_count }}">
                                    <div class="flex items-center justify-end gap-3">
                                        <span class="hidden h-1.5 w-20 overflow-hidden rounded-full bg-neutral-100 sm:block dark:bg-white/10">
                                            <span class="block h-full rounded-full bg-brand-500" style="width: {{ round($contact->open_tasks_count / $maxOpen * 100) }}%"></span>
                                        </span>
                                        <span class="w-6 text-right font-semibold tabular-nums {{ $contact->open_tasks_count ? 'text-neutral-900 dark:text-white' : 'text-neutral-400 dark:text-neutral-500' }}">{{ $contact->open_tasks_count }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3 sm:px-5 text-right">
                                    <div data-actions-menu class="inline-block">
                                        <button type="button" data-actions-toggle aria-expanded="false" aria-label="{{ __('app.common.actions') }}" class="{{ $ui::BTN_GHOST }}">
                                            @include('partials.icon', ['name' => 'dots', 'class' => 'size-5'])
                                        </button>
                                        <div data-actions-panel class="fixed z-50 hidden w-44 overflow-hidden rounded-lg border border-neutral-200 bg-white py-1 text-left shadow-lg dark:border-white/10 dark:bg-neutral-900">
                                            <a href="{{ route('contacts.edit', $contact) }}" class="{{ $ui::MENU_ITEM }}">
                                                @include('partials.icon', ['name' => 'pencil'])
                                                {{ __('app.common.edit') }}
                                            </a>
                                            <form method="POST" action="{{ route('contacts.destroy', $contact) }}" class="border-t border-neutral-100 dark:border-white/5"
                                                  data-confirm="{{ __('app.contacts.delete_confirm', ['name' => $contact->name]) }}" data-confirm-variant="danger" data-confirm-ok="{{ __('app.common.delete') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="{{ $ui::MENU_ITEM }} text-red-600 dark:text-red-400">
                                                    @include('partials.icon', ['name' => 'trash'])
                                                    {{ __('app.common.delete') }}
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p data-datatable-empty hidden class="px-5 py-10 text-center text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.common.no_results') }}</p>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-neutral-100 px-5 py-3 text-sm text-neutral-500 dark:border-white/5 dark:text-neutral-400">
                <p data-datatable-info aria-live="polite"></p>
                <nav data-datatable-pager class="flex items-center gap-1" aria-label="{{ __('app.datatable.pages') }}"></nav>
            </div>
        </div>
    @endif

    @include('contacts.partials.create-dialog')
@endsection
