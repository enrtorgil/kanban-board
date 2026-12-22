{{-- Priority signal bars. Params: priority (Priority), class --}}
<svg class="{{ $class ?? 'size-4' }} shrink-0" viewBox="0 0 16 16" role="img" aria-label="{{ $priority->label() }}">
    <title>{{ $priority->label() }}</title>
    @foreach ([[2, 10], [6.5, 6.75], [11, 3.5]] as $bar => [$x, $y])
        <rect x="{{ $x }}" y="{{ $y }}" width="3" height="{{ 14 - $y }}" rx="1" @if ($bar < $priority->bars()) fill="{{ $priority->color() }}" @else fill="currentColor" opacity="0.22" @endif/>
    @endforeach
</svg>
