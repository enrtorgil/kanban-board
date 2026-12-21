{{-- Simplified Union Jack without clipPath, so repeated renders never share ids --}}
<svg class="{{ $class ?? 'h-4 w-6' }} shrink-0 rounded-[2px] shadow-sm ring-1 ring-black/10" viewBox="0 0 60 40" preserveAspectRatio="none" aria-hidden="true">
    <rect width="60" height="40" fill="#012169"/>
    <path d="M0,0 L60,40 M60,0 L0,40" stroke="#fff" stroke-width="8"/>
    <path d="M0,0 L60,40 M60,0 L0,40" stroke="#C8102E" stroke-width="3.5"/>
    <path d="M30,0 v40 M0,20 h60" stroke="#fff" stroke-width="13"/>
    <path d="M30,0 v40 M0,20 h60" stroke="#C8102E" stroke-width="8"/>
</svg>
