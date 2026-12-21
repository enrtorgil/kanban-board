@php($guest = (bool) auth()->user()?->is_guest)
<dialog id="logout-dialog" class="{{ \App\Support\Ui::DIALOG }} {{ $guest ? 'max-w-md' : 'max-w-sm' }}">
    <div class="p-5">
        <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.auth.logout_confirm_title') }}</h2>
        <p class="mt-1.5 text-sm text-neutral-500 dark:text-neutral-400">
            {{ $guest ? __('app.auth.logout_confirm_guest') : __('app.auth.logout_confirm_body') }}
        </p>

        <div class="mt-5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-end">
            @if ($guest)
                <a href="{{ route('projects.export-all') }}" class="{{ \App\Support\Ui::BTN_SECONDARY }} sm:mr-auto">
                    @include('partials.icon', ['name' => 'download'])
                    {{ __('app.projects.export_all') }}
                </a>
            @endif
            <button type="button" data-dialog-close class="{{ \App\Support\Ui::BTN_SECONDARY }}">{{ __('app.common.cancel') }}</button>
            <form method="POST" action="{{ route('logout') }}" class="flex">
                @csrf
                <button type="submit" class="{{ \App\Support\Ui::BTN_DANGER }} w-full">{{ __('app.nav.logout') }}</button>
            </form>
        </div>
    </div>
</dialog>
