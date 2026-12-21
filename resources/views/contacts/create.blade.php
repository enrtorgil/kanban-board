@extends('layouts.app')

@section('title', __('app.contacts.new'))

@php($ui = \App\Support\Ui::class)

@section('breadcrumb')
    @include('partials.breadcrumb', ['items' => [[__('app.nav.contacts'), route('contacts.index')], [__('app.contacts.new'), null]]])
@endsection

@section('content')
    <div class="mx-auto max-w-2xl">
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ __('app.contacts.new') }}</h1>
        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.contacts.new_hint') }}</p>

        <form method="POST" action="{{ route('contacts.store') }}" class="{{ $ui::CARD }} mt-6 flex flex-col gap-5 sm:p-7">
            @csrf
            @include('contacts.partials.form')
            <div class="flex justify-end gap-2 border-t border-neutral-100 pt-5 dark:border-white/5">
                <a href="{{ route('contacts.index') }}" class="{{ $ui::BTN_SECONDARY }}">{{ __('app.common.cancel') }}</a>
                <button type="submit" class="{{ $ui::BTN_PRIMARY }}">{{ __('app.contacts.create') }}</button>
            </div>
        </form>
    </div>
@endsection
