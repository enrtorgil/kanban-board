<label class="inline-flex cursor-pointer items-center gap-3">
    <input type="checkbox" name="{{ $name }}" value="1" @if (! empty($id)) id="{{ $id }}" @endif @checked($checked ?? false) class="peer sr-only">
    <span class="relative h-6 w-11 shrink-0 rounded-full bg-neutral-300 transition-colors after:absolute after:left-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:bg-brand-600 peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500/40 peer-focus-visible:ring-offset-2 peer-focus-visible:ring-offset-white dark:bg-neutral-700 dark:peer-focus-visible:ring-offset-neutral-900"></span>
    @if (! empty($label))
        <span class="text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ $label }}</span>
    @endif
</label>
