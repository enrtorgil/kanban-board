{{-- Any <form data-confirm="..."> or <button data-confirm="..."> asks here first (see app.js) --}}
<dialog id="confirm-dialog" class="{{ \App\Support\Ui::DIALOG }} max-w-sm">
    <div class="p-5">
        <h2 data-confirm-title class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.common.confirm_title') }}</h2>
        <p data-confirm-body class="mt-1.5 text-sm text-neutral-500 dark:text-neutral-400"></p>

        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-confirm-cancel class="{{ \App\Support\Ui::BTN_SECONDARY }}">{{ __('app.common.cancel') }}</button>
            <button type="button" data-confirm-ok class="{{ \App\Support\Ui::BTN_PRIMARY }}">{{ __('app.common.confirm') }}</button>
        </div>
    </div>
</dialog>
