@extends('layouts.app')

@section('title', $user->is_guest ? __('app.guest.claim_title') : __('app.nav.profile'))

@php($ui = \App\Support\Ui::class)

@section('content')
    <div class="space-y-6 {{ $user->is_guest ? 'mx-auto max-w-3xl' : '' }}">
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

            <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                <form method="POST" action="{{ route('profile.update') }}" class="{{ $ui::PANEL }}">
                    @csrf
                    @method('PUT')
                    <section class="p-5 sm:p-6">
                        <h2 class="text-base font-semibold text-neutral-900 dark:text-white">{{ __('app.profile.details') }}</h2>
                        <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.profile.details_hint') }}</p>
                        <div class="mt-4 grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="name" class="{{ $ui::LABEL }}">{{ __('app.auth.name') }}</label>
                                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="120" autocomplete="name" class="{{ $ui::INPUT }}">
                            </div>
                            <div>
                                <label for="email" class="{{ $ui::LABEL }}">{{ __('app.auth.email') }}</label>
                                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email" class="{{ $ui::INPUT }}">
                            </div>
                        </div>
                    </section>

                    <fieldset class="border-t border-neutral-100 p-5 sm:p-6 dark:border-white/5">
                        <legend class="sr-only">{{ __('app.profile.change_password') }}</legend>
                        <h2 class="text-base font-semibold text-neutral-900 dark:text-white">{{ __('app.profile.change_password') }}</h2>
                        <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.profile.change_password_hint') }}</p>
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

                    <div class="rounded-b-xl border-t border-neutral-100 bg-neutral-50 p-5 sm:px-6 dark:border-white/5 dark:bg-white/[0.02]">
                        <div class="flex flex-wrap items-end gap-x-5 gap-y-4">
                            <div class="min-w-56 flex-1 sm:max-w-sm">
                                <label for="current_password" class="{{ $ui::LABEL }}">{{ __('app.profile.current_password') }}</label>
                                <div class="relative">
                                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="{{ $ui::INPUT }} pr-11">
                                    @include('partials.eye-toggle')
                                </div>
                            </div>
                            <button type="submit" class="{{ $ui::BTN_PRIMARY }} ml-auto">{{ __('app.common.save') }}</button>
                        </div>
                        <p class="{{ $ui::HINT }}">{{ __('app.profile.current_password_hint') }}</p>
                    </div>
                </form>

                <div class="space-y-6">
                    <section class="{{ $ui::CARD }} sm:p-6">
                        <div class="flex items-center gap-4">
                            <div class="relative shrink-0">
                                <form method="POST" action="{{ route('profile.photo') }}" enctype="multipart/form-data">
                                    @csrf
                                    <label class="group/photo relative block cursor-pointer rounded-full focus-within:ring-2 focus-within:ring-brand-500 focus-within:ring-offset-2 dark:focus-within:ring-offset-neutral-900"
                                           title="{{ __('app.profile.photo_change') }}">
                                        @include('partials.avatar', ['name' => $user->name, 'photo' => $user->photoUrl(), 'color' => null, 'guest' => false, 'title' => null, 'class' => 'size-16', 'text' => 'text-xl'])
                                        <span class="absolute inset-0 grid place-items-center rounded-full bg-neutral-950/55 text-white opacity-0 transition group-hover/photo:opacity-100 group-focus-within/photo:opacity-100">
                                            @include('partials.icon', ['name' => 'camera', 'class' => 'size-6'])
                                        </span>
                                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif" data-autosubmit aria-label="{{ __('app.profile.photo_change') }}" class="sr-only">
                                    </label>
                                </form>
                                @if ($user->photo)
                                    <form method="POST" action="{{ route('profile.photo.destroy') }}" class="absolute -bottom-0.5 -right-0.5">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="{{ __('app.contacts.photo_remove') }}" aria-label="{{ __('app.contacts.photo_remove') }}"
                                                class="grid size-6 place-items-center rounded-full bg-white text-neutral-500 shadow-sm ring-1 ring-neutral-200 transition hover:text-red-600 dark:bg-neutral-800 dark:text-neutral-300 dark:ring-white/10 dark:hover:text-red-400">
                                            @include('partials.icon', ['name' => 'x', 'class' => 'size-3.5', 'stroke' => 2])
                                        </button>
                                    </form>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-lg font-semibold text-neutral-900 dark:text-white">{{ $user->name }}</p>
                                <p class="truncate text-sm text-neutral-500 dark:text-neutral-400">{{ $user->email }}</p>
                                <p class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-neutral-500 dark:text-neutral-400">
                                    <span class="rounded-full bg-brand-500/10 px-2 py-0.5 font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                        {{ $user->isSuperadmin() ? __('app.users.role_superadmin') : __('app.users.role_user') }}
                                    </span>
                                    {{ __('app.profile.member_since', ['date' => $user->created_at->isoFormat('LL')]) }}
                                </p>
                            </div>
                        </div>
                        @error('photo')
                            <p class="mt-3 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @else
                            <p class="{{ $ui::HINT }} mt-3">{{ __('app.profile.photo_hint') }}</p>
                        @enderror
                        <div class="mt-5 grid grid-cols-3 divide-x divide-neutral-100 rounded-lg bg-neutral-50 py-3 text-center dark:divide-white/5 dark:bg-white/[0.03]">
                            @foreach (['projects' => [__('app.nav.projects'), route('projects.index')], 'tasks' => [__('app.profile.tasks'), route('summary')], 'contacts' => [__('app.nav.contacts'), route('contacts.index')]] as $key => [$label, $url])
                                <a href="{{ $url }}" class="group px-2">
                                    <span class="block text-xl font-bold tabular-nums text-neutral-900 transition group-hover:text-brand-600 dark:text-white dark:group-hover:text-brand-400">{{ $stats[$key] }}</span>
                                    <span class="block text-xs text-neutral-500 dark:text-neutral-400">{{ $label }}</span>
                                </a>
                            @endforeach
                        </div>
                    </section>

                    <section class="{{ $ui::CARD }} ring-red-200 sm:p-6 dark:ring-red-500/20">
                        <h2 class="text-base font-semibold text-red-700 dark:text-red-400">{{ __('app.profile.delete_title') }}</h2>
                        <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">{{ __('app.profile.delete_body') }}</p>
                        @if ($sharedOwned->isNotEmpty())
                            <div class="mt-3 rounded-lg bg-amber-500/10 px-3 py-2.5 text-sm text-amber-900 dark:text-amber-100">
                                <p>{{ __('app.profile.delete_shared') }}</p>
                                <ul class="mt-1.5 flex flex-wrap gap-x-3 gap-y-1">
                                    @foreach ($sharedOwned as $sharedProject)
                                        <li><a href="{{ route('projects.edit', $sharedProject) }}#members" class="font-semibold underline-offset-2 hover:underline">{{ $sharedProject->name }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <form method="POST" action="{{ route('profile.destroy') }}" class="mt-4 flex flex-wrap items-end gap-3"
                              data-confirm="{{ __('app.profile.delete_confirm') }}" data-confirm-variant="danger" data-confirm-ok="{{ __('app.profile.delete') }}">
                            @csrf
                            @method('DELETE')
                            <div class="min-w-48 flex-1">
                                <label for="delete_password" class="{{ $ui::LABEL }}">{{ __('app.profile.current_password') }}</label>
                                <input id="delete_password" name="current_password" type="password" required autocomplete="current-password" class="{{ $ui::INPUT }}">
                            </div>
                            <button type="submit" class="{{ $ui::BTN_DANGER }}">{{ __('app.profile.delete') }}</button>
                        </form>
                    </section>
                </div>
            </div>
        @endif
    </div>
@endsection
