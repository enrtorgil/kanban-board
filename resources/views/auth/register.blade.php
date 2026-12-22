@extends('layouts.auth')

@section('title', __('app.auth.title_register'))

@php($ui = \App\Support\Ui::class)

@section('form')
    <h2 class="text-xl font-semibold text-neutral-900 dark:text-white">{{ __('app.auth.title_register') }}</h2>
    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
        {{ \App\Http\Controllers\Auth\RegisterController::firstAccount() ? __('app.auth.register_first_hint') : __('app.auth.register_hint') }}
    </p>

    <form method="POST" action="{{ route('register.store') }}" class="mt-6 flex flex-col gap-4">
        @csrf
        @include('auth.partials.account-fields', ['email' => request()->query('email')])
        <button type="submit" class="{{ $ui::BTN_PRIMARY }} w-full py-2.5">{{ __('app.auth.register') }}</button>
    </form>

    <p class="mt-auto pt-8 text-center text-sm text-neutral-500 dark:text-neutral-400">
        {{ __('app.auth.have_account') }}
        <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-500 dark:text-brand-400">{{ __('app.auth.login_link') }}</a>
    </p>
@endsection
