@extends('layouts.auth')

@section('title', __('app.auth.title_forgot'))

@php($ui = \App\Support\Ui::class)

@section('form')
    <h2 class="text-xl font-semibold text-neutral-900 dark:text-white">{{ __('app.auth.title_forgot') }}</h2>
    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.auth.forgot_hint') }}</p>

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 flex flex-col gap-4">
        @csrf
        <div>
            <label for="email" class="{{ $ui::LABEL }}">{{ __('app.auth.email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="{{ $ui::INPUT }} py-2.5">
        </div>
        <button type="submit" class="{{ $ui::BTN_PRIMARY }} w-full py-2.5">{{ __('app.auth.send_link') }}</button>
    </form>

    <p class="mt-auto pt-8 text-center text-sm">
        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 font-semibold text-brand-600 hover:text-brand-500 dark:text-brand-400">
            @include('partials.icon', ['name' => 'arrow-left'])
            {{ __('app.auth.back_to_login') }}
        </a>
    </p>
@endsection
