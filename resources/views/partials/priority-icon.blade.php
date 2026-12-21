{{-- Priority signal bars, or an alert mark for the highest. Params: priority (Priority), class --}}
<svg class="{{ $class ?? 'size-4' }} shrink-0" viewBox="0 0 16 16" role="img" aria-label="{{ $priority->label() }}">
    <title>{{ $priority->label() }}</title>
    @if ($priority === \App\Enums\Priority::Highest)
        <rect x="1.5" y="1.5" width="13" height="13" rx="3" fill="{{ $priority->color() }}"/>
        <path d="M8 4.6v4.4" stroke="#ffffff" stroke-width="1.9" stroke-linecap="round"/>
        <circle cx="8" cy="11.6" r="1.05" fill="#ffffff"/>
    @else
        @foreach ([[2, 10], [6.5, 6.75], [11, 3.5]] as $bar => [$x, $y])
            <rect x="{{ $x }}" y="{{ $y }}" width="3" height="{{ 14 - $y }}" rx="1" @if ($bar < $priority->bars()) fill="{{ $priority->color() }}" @else fill="currentColor" opacity="0.22" @endif/>
        @endforeach
    @endif
</svg>
