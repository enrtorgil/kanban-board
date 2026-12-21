{{-- Priority arrows. Params: priority (Priority), class --}}
<svg class="{{ $class ?? 'size-4' }} shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="{{ $priority->color() }}" role="img" aria-label="{{ $priority->label() }}">
    <title>{{ $priority->label() }}</title>
    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $priority->icon() }}"/>
</svg>
