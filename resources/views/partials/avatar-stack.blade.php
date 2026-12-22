{{-- Overlapping avatars of a contact list. Params: contacts, class (size), text (font size), ring (outline classes matching the background), max --}}
@php($max = $max ?? 3)
<span class="flex shrink-0 -space-x-1.5" title="{{ $contacts->pluck('name')->implode(', ') }}">
    @foreach ($contacts->take($contacts->count() > $max ? $max - 1 : $max) as $contact)
        @include('partials.avatar', ['name' => $contact->name, 'color' => $contact->color, 'photo' => $contact->photoUrl(), 'class' => $class, 'text' => $text, 'title' => null, 'guest' => false, 'ring' => $ring])
    @endforeach
    @if ($contacts->count() > $max)
        <span class="{{ $class }} grid shrink-0 place-items-center rounded-full bg-neutral-200 {{ $text }} font-semibold text-neutral-600 ring-2 {{ $ring }} dark:bg-neutral-700 dark:text-neutral-200">+{{ $contacts->count() - $max + 1 }}</span>
    @endif
</span>
