<div id="toast-container" class="pointer-events-none fixed inset-x-4 top-4 z-[100] ml-auto flex max-w-sm flex-col gap-2 sm:inset-x-6 sm:top-6"
     data-close-label="{{ __('app.common.close') }}" data-error-text="{{ __('app.common.request_failed') }}"
     data-expired-text="{{ __('app.common.session_expired') }}"></div>

@php
    $messages = collect([
        ['success', session('status')],
        ['error', session('error')],
        ['warning', session('warning')],
    ])->filter(fn ($m) => filled($m[1]))->concat(collect($errors->all())->map(fn ($e) => ['error', $e]))->values();
@endphp
<script type="application/json" id="flash-messages">@json($messages)</script>
