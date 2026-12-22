@extends('layouts.app')

@section('title', __('app.nav.users'))

@php($ui = \App\Support\Ui::class)

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ __('app.nav.users') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.users.subtitle') }}</p>
        </div>
        <form method="POST" action="{{ route('admin.guests.purge') }}" class="flex items-center gap-3"
              data-confirm="{{ __('app.users.purge_confirm', ['hours' => \App\Support\Guests::TTL_HOURS]) }}" data-confirm-variant="danger">
            @csrf
            @method('DELETE')
            <span class="text-sm text-neutral-500 dark:text-neutral-400">{{ trans_choice('app.users.guests_active', $guests, ['count' => $guests]) }}</span>
            <button type="submit" class="{{ $ui::BTN_SECONDARY }}" @disabled($guests === 0)>
                @include('partials.icon', ['name' => 'trash'])
                {{ __('app.users.purge_guests') }}
            </button>
        </form>
    </div>

    <div class="mt-6 max-w-sm">
        <label class="relative block">
            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400">@include('partials.icon', ['name' => 'search'])</span>
            <input type="search" data-list-filter="users" placeholder="{{ __('app.users.search') }}" aria-label="{{ __('app.users.search') }}" class="{{ $ui::INPUT }} pl-9">
        </label>
    </div>

    <div class="{{ $ui::PANEL }} mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table id="users" class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:border-white/10 dark:bg-white/[0.03] dark:text-neutral-400">
                    <tr>
                        <th class="px-5 py-3">{{ __('app.users.user') }}</th>
                        <th class="px-5 py-3">{{ __('app.users.role') }}</th>
                        <th class="hidden px-5 py-3 md:table-cell">{{ __('app.nav.projects') }}</th>
                        <th class="hidden px-5 py-3 lg:table-cell">{{ __('app.users.last_seen') }}</th>
                        <th class="px-5 py-3">{{ __('app.users.state') }}</th>
                        <th class="px-5 py-3"><span class="sr-only">{{ __('app.common.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-white/5">
                    @foreach ($users as $listed)
                        @php($self = $listed->is(auth()->user()))
                        <tr data-list-item="{{ Str::lower($listed->name.' '.$listed->email) }}" class="{{ $listed->is_active ? '' : 'opacity-60' }}">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    @include('partials.avatar', ['name' => $listed->name, 'guest' => $listed->is_guest, 'photo' => $listed->photoUrl(), 'class' => 'size-9', 'text' => 'text-xs'])
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-neutral-900 dark:text-white">{{ $listed->name }} @if ($self)<span class="text-xs font-normal text-neutral-400">({{ __('app.users.you') }})</span>@endif</p>
                                        <p class="truncate text-xs text-neutral-500 dark:text-neutral-400">{{ $listed->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                @if ($listed->isSuperadmin())
                                    <span class="rounded-md bg-brand-500/10 px-2 py-0.5 text-xs font-semibold text-brand-700 dark:text-brand-300">{{ __('app.users.role_superadmin') }}</span>
                                @else
                                    <span class="rounded-md bg-neutral-100 px-2 py-0.5 text-xs font-medium text-neutral-600 dark:bg-white/5 dark:text-neutral-300">{{ __('app.users.role_user') }}</span>
                                @endif
                            </td>
                            <td class="hidden px-5 py-3 tabular-nums text-neutral-600 dark:text-neutral-300 md:table-cell">{{ $listed->projects_count }}</td>
                            <td class="hidden px-5 py-3 text-neutral-500 dark:text-neutral-400 lg:table-cell">{{ $listed->last_seen_at?->diffForHumans() ?? '-' }}</td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $listed->is_active ? 'text-green-700 dark:text-green-400' : 'text-neutral-500' }}">
                                    <span class="size-1.5 rounded-full {{ $listed->is_active ? 'bg-green-500' : 'bg-neutral-400' }}"></span>
                                    {{ $listed->is_active ? __('app.users.active') : __('app.users.inactive') }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                @unless ($self)
                                    <div data-actions-menu class="inline-block">
                                        <button type="button" data-actions-toggle aria-expanded="false" aria-label="{{ __('app.common.actions') }}" class="{{ $ui::BTN_GHOST }}">
                                            @include('partials.icon', ['name' => 'dots', 'class' => 'size-5'])
                                        </button>
                                        <div data-actions-panel class="fixed z-50 hidden w-56 overflow-hidden rounded-lg border border-neutral-200 bg-white py-1 text-left shadow-lg dark:border-white/10 dark:bg-neutral-900">
                                            @if (\App\Support\Impersonation::allows(auth()->user(), $listed))
                                                <form method="POST" action="{{ route('admin.users.impersonate', $listed) }}" class="border-b border-neutral-100 dark:border-white/5">
                                                    @csrf
                                                    <button type="submit" class="{{ $ui::MENU_ITEM }}">{{ __('app.impersonation.view_as') }}</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('admin.users.active', $listed) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="{{ $ui::MENU_ITEM }}">{{ $listed->is_active ? __('app.users.disable') : __('app.users.enable') }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.users.role', $listed) }}"
                                                  data-confirm="{{ $listed->isSuperadmin() ? __('app.users.demote_confirm', ['name' => $listed->name]) : __('app.users.promote_confirm', ['name' => $listed->name]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="{{ $ui::MENU_ITEM }}">{{ $listed->isSuperadmin() ? __('app.users.demote') : __('app.users.promote') }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.users.destroy', $listed) }}" class="border-t border-neutral-100 dark:border-white/5"
                                                  data-confirm="{{ __('app.users.delete_confirm', ['name' => $listed->name]) }}" data-confirm-variant="danger" data-confirm-ok="{{ __('app.common.delete') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="{{ $ui::MENU_ITEM }} text-red-600 dark:text-red-400">{{ __('app.common.delete') }}</button>
                                            </form>
                                        </div>
                                    </div>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <p data-list-empty="users" class="hidden py-10 text-center text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.common.no_results') }}</p>
@endsection
