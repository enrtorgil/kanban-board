@extends('layouts.app')

@section('title', __('app.nav.dashboard'))

@section('content')
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ __('app.nav.dashboard') }}</h1>
        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.home.empty_hint') }}</p>
    </div>

    @include('projects.partials.empty')
@endsection
