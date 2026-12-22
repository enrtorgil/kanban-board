{{-- A photo, the guest picture or initials on a color. Params: name, photo (url), color (null = brand), guest, class (size), text (font size), title, ring (true or outline classes, for stacked avatars) --}}
@php($initials = \App\Models\Contact::initialsOf($name ?? '?') ?: '?')
@php($outline = empty($ring) ? '' : ' ring-2 '.(is_string($ring) ? $ring : 'ring-neutral-100 dark:ring-neutral-950'))
@if (! empty($photo))
    <img src="{{ $photo }}" alt="" loading="lazy" class="{{ $class ?? 'size-8' }} shrink-0 rounded-full object-cover{{ $outline }}"
         @if (! empty($title)) title="{{ $title }}" @endif>
@elseif (! empty($guest))
    <span class="{{ $class ?? 'size-8' }} grid shrink-0 overflow-hidden rounded-full bg-linear-to-br from-brand-400 to-brand-600 dark:from-brand-500 dark:to-brand-800"
          @if (! empty($title)) title="{{ $title }}" @endif>
        <svg class="size-full" viewBox="0 0 32 32" aria-hidden="true">
            <g transform="rotate(-8 16 17)">
                <rect x="8.5" y="8" width="15" height="17.5" rx="3.2" class="fill-white"/>
                <rect x="11" y="10.6" width="6" height="2.2" rx="1.1" class="fill-amber-500"/>
                <circle cx="13.2" cy="17" r="1.35" class="fill-brand-900"/>
                <circle cx="18.8" cy="17" r="1.35" class="fill-brand-900"/>
                <path d="M13.6 20.6c1.4 1.1 3.4 1.1 4.8 0" fill="none" stroke-width="1.4" stroke-linecap="round" class="stroke-brand-900"/>
            </g>
        </svg>
    </span>
@elseif (! empty($color))
    <span class="{{ $class ?? 'size-8' }} grid shrink-0 place-items-center rounded-full {{ $text ?? 'text-xs' }} font-semibold{{ $outline }}"
          style="background-color: {{ $color }}; color: {{ \App\Support\Colors::contrast($color) }}"
          @if (! empty($title)) title="{{ $title }}" @endif>{{ $initials }}</span>
@else
    <span class="{{ $class ?? 'size-8' }} grid shrink-0 place-items-center rounded-full bg-brand-500/15 {{ $text ?? 'text-xs' }} font-semibold text-brand-700 dark:bg-brand-500/20 dark:text-brand-300"
          @if (! empty($title)) title="{{ $title }}" @endif>{{ $initials }}</span>
@endif
