<dialog id="logout-dialog" class="{{ \App\Support\Ui::DIALOG }} max-w-sm">
    <div class="p-5">
        <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.auth.logout_confirm_title') }}</h2>
        <p class="mt-1.5 text-sm text-neutral-500 dark:text-neutral-400">
            {{ auth()->user()?->is_guest ? __('app.auth.logout_confirm_guest') : __('app.auth.logout_confirm_body') }}
        </p>

        <div class="mt-5 flex flex-wrap justify-end gap-2">
            <button type="button" data-dialog-close class="{{ \App\Support\Ui::BTN_SECONDARY }}">{{ __('app.common.cancel') }}</button>
            @if (auth()->user()?->is_guest)
                <a href="{{ route('projects.export-all') }}" class="{{ \App\Support\Ui::BTN_SECONDARY }}">
                    @include('partials.icon', ['name' => 'download'])
                    {{ __('app.projects.export_all') }}
                </a>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="{{ \App\Support\Ui::BTN_DANGER }}">{{ __('app.nav.logout') }}</button>
            </form>
        </div>
    </div>
</dialog>
