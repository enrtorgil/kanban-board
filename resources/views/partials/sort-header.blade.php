{{-- Sortable datatable header. Params: label --}}
<button type="button" data-datatable-sort class="inline-flex items-center gap-1 uppercase tracking-wider transition hover:text-neutral-900 dark:hover:text-white">
    {{ $label }}
    <svg class="datatable-sort size-3.5" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path class="sort-up" d="M8 3.5 11 7H5Z"/><path class="sort-down" d="M8 12.5 5 9h6Z"/></svg>
</button>
