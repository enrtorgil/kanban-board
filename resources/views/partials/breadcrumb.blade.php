{{-- Params: items = [[label, url|null], ...] --}}
<nav aria-label="Breadcrumb" class="mb-4 flex min-w-0 items-center gap-1.5 text-sm text-neutral-500 dark:text-neutral-400 lg:mb-0">
    @foreach ($items as [$label, $url])
        @if (! $loop->first)
            @include('partials.icon', ['name' => 'chevron-right', 'class' => 'size-3.5 text-neutral-400 dark:text-neutral-600'])
        @endif
        @if ($url)
            <a href="{{ $url }}" class="truncate transition hover:text-neutral-900 dark:hover:text-white">{{ $label }}</a>
        @else
            <span class="truncate font-medium text-neutral-800 dark:text-neutral-200" aria-current="page">{{ $label }}</span>
        @endif
    @endforeach
</nav>
