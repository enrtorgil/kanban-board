{{-- Initials on a color. Params: name, color (null = brand), class (size), text (font size), title --}}
@php($initials = \App\Models\Contact::initialsOf($name ?? '?') ?: '?')
@if (! empty($color))
    <span class="{{ $class ?? 'size-8' }} grid shrink-0 place-items-center rounded-full {{ $text ?? 'text-xs' }} font-semibold ring-2 ring-white dark:ring-neutral-900"
          style="background-color: {{ $color }}; color: {{ \App\Support\Colors::contrast($color) }}"
          @if (! empty($title)) title="{{ $title }}" @endif>{{ $initials }}</span>
@else
    <span class="{{ $class ?? 'size-8' }} grid shrink-0 place-items-center rounded-full bg-brand-500/15 {{ $text ?? 'text-xs' }} font-semibold text-brand-700 dark:bg-brand-500/20 dark:text-brand-300"
          @if (! empty($title)) title="{{ $title }}" @endif>{{ $initials }}</span>
@endif
