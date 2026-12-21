{{-- Jira-like issue type badge. Params: type (TaskType), class --}}
<span class="{{ $class ?? 'size-4' }} inline-grid shrink-0 place-items-center rounded-[4px]" style="background-color: {{ $type->color() }}" title="{{ $type->label() }}">
    <svg class="size-[85%]" fill="none" viewBox="0 0 24 24" stroke-width="2.6" stroke="#ffffff" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $type->icon() }}"/></svg>
    <span class="sr-only">{{ $type->label() }}</span>
</span>
