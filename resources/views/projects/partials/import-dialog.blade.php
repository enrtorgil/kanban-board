@once
    @php($ui = \App\Support\Ui::class)
    <dialog id="import-dialog" class="{{ $ui::DIALOG }}">
        <form method="POST" action="{{ route('projects.import') }}" enctype="multipart/form-data" class="p-5">
            @csrf
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.transfer.import_title') }}</h2>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.transfer.import_body') }}</p>
                </div>
                <button type="button" data-dialog-close class="rounded-md p-1 text-neutral-500 hover:bg-neutral-100 dark:text-neutral-400 dark:hover:bg-white/5" aria-label="{{ __('app.common.close') }}">
                    @include('partials.icon', ['name' => 'x', 'class' => 'size-5'])
                </button>
            </div>

            <div class="mt-5 flex items-start gap-3 rounded-lg bg-neutral-50 px-3.5 py-3 ring-1 ring-neutral-200 dark:bg-white/[0.03] dark:ring-white/10">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-neutral-800 dark:text-neutral-200">{{ __('app.transfer.replace') }}</p>
                    <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.transfer.replace_hint') }}</p>
                </div>
                @include('partials.toggle', ['name' => 'replace', 'label' => null])
            </div>

            <label class="mt-4 flex cursor-pointer flex-col items-center gap-2 rounded-xl border-2 border-dashed border-neutral-300 px-4 py-8 text-center transition hover:border-brand-400 hover:bg-brand-50/50 dark:border-white/15 dark:hover:border-brand-500/50 dark:hover:bg-brand-500/5">
                @include('partials.icon', ['name' => 'upload', 'class' => 'size-7 text-brand-600 dark:text-brand-400'])
                <span class="text-sm font-medium text-neutral-700 dark:text-neutral-200">{{ __('app.transfer.choose_file') }}</span>
                <span class="text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.transfer.file_hint', ['max' => 5]) }}</span>
                <input type="file" name="file" accept="application/json,.json" required data-autosubmit class="sr-only">
            </label>

            <p class="mt-4 flex gap-2 text-xs text-neutral-500 dark:text-neutral-400">
                @include('partials.icon', ['name' => 'info', 'class' => 'size-4'])
                {{ __('app.transfer.import_note') }}
            </p>
        </form>
    </dialog>
@endonce
