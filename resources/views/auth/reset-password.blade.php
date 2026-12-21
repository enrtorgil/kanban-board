@extends('layouts.auth')

@section('title', __('app.auth.title_reset'))

@php($ui = \App\Support\Ui::class)

@section('form')
    <h2 class="text-xl font-semibold text-neutral-900 dark:text-white">{{ __('app.auth.title_reset') }}</h2>

    <form method="POST" action="{{ route('password.update') }}" class="mt-6 flex flex-col gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="email" class="{{ $ui::LABEL }}">{{ __('app.auth.email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email" class="{{ $ui::INPUT }} py-2.5">
        </div>
        <div>
            <label for="password" class="{{ $ui::LABEL }}">{{ __('app.auth.new_password') }}</label>
            <div class="relative">
                <input id="password" name="password" type="password" required autocomplete="new-password" class="{{ $ui::INPUT }} py-2.5 pr-11">
                @include('partials.eye-toggle')
            </div>
            <p class="{{ $ui::HINT }}">{{ __('app.auth.password_rules') }}</p>
        </div>
        <div>
            <label for="password_confirmation" class="{{ $ui::LABEL }}">{{ __('app.auth.password_confirmation') }}</label>
            <div class="relative">
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="{{ $ui::INPUT }} py-2.5 pr-11">
                @include('partials.eye-toggle')
            </div>
        </div>
        <button type="submit" class="{{ $ui::BTN_PRIMARY }} w-full py-2.5">{{ __('app.auth.reset') }}</button>
    </form>
@endsection
