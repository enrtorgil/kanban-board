@php
    $ui = \App\Support\Ui::class;
    $reopen = ($errors->any() && old('_form') === 'contact-create') || request()->boolean('new');
@endphp
<dialog id="contact-create" class="{{ $ui::DIALOG }} max-w-xl" @if ($reopen) data-open-on-load @endif>
    <form method="POST" action="{{ route('contacts.store') }}" enctype="multipart/form-data" class="flex flex-col">
        @csrf
        <input type="hidden" name="_form" value="contact-create">
        <div class="flex items-start justify-between gap-4 border-b border-neutral-100 px-5 py-4 dark:border-white/5">
            <div>
                <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.contacts.new') }}</h2>
                <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.contacts.new_hint') }}</p>
            </div>
            <button type="button" data-dialog-close class="rounded-md p-1 text-neutral-500 hover:bg-neutral-100 dark:text-neutral-400 dark:hover:bg-white/5" aria-label="{{ __('app.common.close') }}">
                @include('partials.icon', ['name' => 'x', 'class' => 'size-5'])
            </button>
        </div>

        <div class="px-5 py-5">
            @include('contacts.partials.form', ['contact' => new \App\Models\Contact(['color' => \App\Support\Colors::random()])])
        </div>

        <div class="flex justify-end gap-2 border-t border-neutral-100 px-5 py-4 dark:border-white/5">
            <button type="button" data-dialog-close class="{{ $ui::BTN_SECONDARY }}">{{ __('app.common.cancel') }}</button>
            <button type="submit" class="{{ $ui::BTN_PRIMARY }}">{{ __('app.contacts.create') }}</button>
        </div>
    </form>
</dialog>
