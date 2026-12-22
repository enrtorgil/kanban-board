{{-- Shown while a superadmin sees the app as another account --}}
@if (\App\Support\Impersonation::active())
    <div class="sticky top-0 z-40 flex flex-wrap items-center justify-center gap-x-3 gap-y-1 bg-amber-400 px-4 py-2 text-center text-sm font-medium text-amber-950">
        <span class="flex items-center gap-2">
            @include('partials.icon', ['name' => 'M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z', 'class' => 'size-4', 'stroke' => 2])
            {{ __('app.impersonation.banner', ['name' => $user->name]) }}
        </span>
        <form method="POST" action="{{ route('impersonate.stop') }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="rounded-md bg-amber-950/15 px-2.5 py-1 text-xs font-semibold transition hover:bg-amber-950/25">
                {{ __('app.impersonation.back', ['name' => \App\Support\Impersonation::impersonator()?->name ?? '']) }}
            </button>
        </form>
    </div>
@endif
