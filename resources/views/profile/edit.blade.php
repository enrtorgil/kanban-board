@extends('layouts.app')

@section('title', $user->is_guest ? __('app.guest.claim_title') : __('app.nav.profile'))

@php($ui = \App\Support\Ui::class)

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        @if ($user->is_guest)
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ __('app.guest.claim_title') }}</h1>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.guest.claim_body') }}</p>
            </div>

            @if ($canClaim)
                <form method="POST" action="{{ route('profile.claim') }}" class="{{ $ui::CARD }} flex flex-col gap-4 sm:p-7">
                    @csrf
                    @include('auth.partials.account-fields', ['name' => ''])
                    <div class="flex justify-end pt-1">
                        <button type="submit" class="{{ $ui::BTN_PRIMARY }}">{{ __('app.guest.claim_submit') }}</button>
                    </div>
                </form>
            @else
                <div class="{{ $ui::CARD }} flex flex-wrap items-center justify-between gap-4 sm:p-7">
                    <p class="min-w-0 flex-1 text-sm text-neutral-600 dark:text-neutral-400">{{ __('app.guest.claim_closed') }}</p>
                    <a href="{{ route('projects.export-all') }}" class="{{ $ui::BTN_SECONDARY }}">
                        @include('partials.icon', ['name' => 'download'])
                        {{ __('app.projects.export_all') }}
                    </a>
                </div>
            @endif
        @else
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ __('app.nav.profile') }}</h1>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.profile.subtitle') }}</p>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" class="{{ $ui::CARD }} flex flex-col gap-5 sm:p-7">
                @csrf
                @method('PUT')
                <div class="flex items-center gap-4">
                    @include('partials.avatar', ['name' => $user->name, 'guest' => $user->is_guest, 'class' => 'size-14', 'text' => 'text-lg'])
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-neutral-900 dark:text-white">{{ $user->name }}</p>
                        <p class="text-sm text-neutral-500 dark:text-neutral-400">
                            {{ $user->isSuperadmin() ? __('app.users.role_superadmin') : __('app.users.role_user') }}
                            - {{ __('app.profile.member_since', ['date' => $user->created_at->isoFormat('LL')]) }}
                        </p>
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="name" class="{{ $ui::LABEL }}">{{ __('app.auth.name') }}</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="120" autocomplete="name" class="{{ $ui::INPUT }}">
                    </div>
                    <div>
                        <label for="email" class="{{ $ui::LABEL }}">{{ __('app.auth.email') }}</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email" class="{{ $ui::INPUT }}">
                    </div>
                </div>

                <fieldset class="border-t border-neutral-100 pt-5 dark:border-white/5">
                    <legend class="sr-only">{{ __('app.profile.change_password') }}</legend>
                    <h2 class="text-sm font-semibold text-neutral-900 dark:text-white">{{ __('app.profile.change_password') }}</h2>
                    <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.profile.change_password_hint') }}</p>
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="password" class="{{ $ui::LABEL }}">{{ __('app.auth.new_password') }}</label>
                            <div class="relative">
                                <input id="password" name="password" type="password" autocomplete="new-password" class="{{ $ui::INPUT }} pr-11">
                                @include('partials.eye-toggle')
                            </div>
                        </div>
                        <div>
                            <label for="password_confirmation" class="{{ $ui::LABEL }}">{{ __('app.auth.password_confirmation') }}</label>
                            <div class="relative">
                                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="{{ $ui::INPUT }} pr-11">
                                @include('partials.eye-toggle')
                            </div>
                        </div>
                    </div>
                </fieldset>

                <div class="border-t border-neutral-100 pt-5 dark:border-white/5">
                    <label for="current_password" class="{{ $ui::LABEL }}">{{ __('app.profile.current_password') }}</label>
                    <div class="relative max-w-sm">
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="{{ $ui::INPUT }} pr-11">
                        @include('partials.eye-toggle')
                    </div>
                    <p class="{{ $ui::HINT }}">{{ __('app.profile.current_password_hint') }}</p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="{{ $ui::BTN_PRIMARY }}">{{ __('app.common.save') }}</button>
                </div>
            </form>

            <section class="{{ $ui::CARD }} ring-red-200 sm:p-7 dark:ring-red-500/20">
                <h2 class="text-base font-semibold text-red-700 dark:text-red-400">{{ __('app.profile.delete_title') }}</h2>
                <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">{{ __('app.profile.delete_body') }}</p>
                <form method="POST" action="{{ route('profile.destroy') }}" class="mt-4 flex flex-wrap items-end gap-3"
                      data-confirm="{{ __('app.profile.delete_confirm') }}" data-confirm-variant="danger" data-confirm-ok="{{ __('app.profile.delete') }}">
                    @csrf
                    @method('DELETE')
                    <div class="w-full max-w-xs">
                        <label for="delete_password" class="{{ $ui::LABEL }}">{{ __('app.profile.current_password') }}</label>
                        <input id="delete_password" name="current_password" type="password" required autocomplete="current-password" class="{{ $ui::INPUT }}">
                    </div>
                    <button type="submit" class="{{ $ui::BTN_DANGER }}">{{ __('app.profile.delete') }}</button>
                </form>
            </section>
        @endif
    </div>
@endsection
