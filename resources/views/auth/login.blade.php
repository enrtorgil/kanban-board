@extends('layouts.auth')

@section('title', __('app.auth.title_login'))

@php($ui = \App\Support\Ui::class)
@php($guests = \App\Models\Setting::enabled('allow_guests'))
@php($registration = \App\Http\Controllers\Auth\RegisterController::open())

@section('form')
    <h2 class="text-xl font-semibold text-neutral-900 dark:text-white">{{ __('app.auth.title_login') }}</h2>
    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.auth.login_hint') }}</p>

    <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 flex flex-col gap-4">
        @csrf
        <div>
            <label for="email" class="{{ $ui::LABEL }}">{{ __('app.auth.email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="{{ $ui::INPUT }} py-2.5">
        </div>
        <div>
            <div class="flex items-center justify-between">
                <label for="password" class="{{ $ui::LABEL }}">{{ __('app.auth.password') }}</label>
                <a href="{{ route('password.request') }}" class="mb-1.5 text-xs font-medium text-brand-600 hover:text-brand-500 dark:text-brand-400">{{ __('app.auth.forgot') }}</a>
            </div>
            <div class="relative">
                <input id="password" name="password" type="password" required autocomplete="current-password" class="{{ $ui::INPUT }} py-2.5 pr-11">
                @include('partials.eye-toggle')
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm text-neutral-600 dark:text-neutral-300">
            <input type="checkbox" name="remember" value="1" class="size-4 rounded accent-brand-600">
            {{ __('app.auth.remember') }}
        </label>
        <button type="submit" class="{{ $ui::BTN_PRIMARY }} w-full py-2.5">{{ __('app.auth.login') }}</button>
    </form>

    @if (\App\Support\Demo::enabled())
        <div class="mt-6 rounded-xl border border-brand-200 bg-brand-50/60 p-4 dark:border-brand-400/20 dark:bg-brand-400/5">
            <p class="text-sm font-semibold text-neutral-900 dark:text-white">{{ __('app.demo.access_title') }}</p>
            <p class="mt-0.5 text-sm text-neutral-600 dark:text-neutral-400">{{ __('app.demo.access_hint') }}</p>
            <div class="mt-3 grid grid-cols-2 gap-2">
                @foreach (\App\Support\Demo::ACCOUNTS as $role => $account)
                    <form method="POST" action="{{ route('login.attempt') }}">
                        @csrf
                        <input type="hidden" name="email" value="{{ $account['email'] }}">
                        <input type="hidden" name="password" value="{{ $account['password'] }}">
                        <button type="submit" class="{{ $ui::BTN_SECONDARY }} w-full">{{ __('app.users.role_'.$role) }}</button>
                    </form>
                @endforeach
            </div>
        </div>
    @endif

    @if ($guests)
        <div class="my-6 flex items-center gap-3 text-xs uppercase tracking-widest text-neutral-400 dark:text-neutral-500">
            <span class="h-px flex-1 bg-neutral-200 dark:bg-white/10"></span>{{ __('app.auth.or') }}<span class="h-px flex-1 bg-neutral-200 dark:bg-white/10"></span>
        </div>

        <form method="POST" action="{{ route('guest.start') }}">
            @csrf
            <button type="submit" class="{{ $ui::BTN_SECONDARY }} w-full py-2.5">
                @include('partials.icon', ['name' => 'sparkles'])
                {{ __('app.auth.guest_button') }}
            </button>
        </form>
        <p class="mt-2 text-center text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.auth.guest_hint') }}</p>
    @endif

    @if ($registration)
        <p class="mt-auto pt-8 text-center text-sm text-neutral-500 dark:text-neutral-400">
            {{ __('app.auth.no_account') }}
            <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:text-brand-500 dark:text-brand-400">{{ __('app.auth.register_link') }}</a>
        </p>
    @endif
@endsection
