@php
    $unseen = \App\Support\Alerts::unseen(auth()->user(), $alerts);
    $tones = ['overdue' => 'bg-red-500', 'today' => 'bg-amber-500', 'tomorrow' => 'bg-sky-500', 'wip' => 'bg-violet-500'];
@endphp
<div class="relative" data-dropdown data-alerts data-seen-url="{{ route('alerts.seen') }}">
    <button type="button" data-dropdown-trigger title="{{ __('app.alerts.title') }}" aria-label="{{ __('app.alerts.title') }}"
            class="relative rounded-md p-2 text-neutral-500 hover:bg-neutral-100 hover:text-neutral-800 dark:text-neutral-400 dark:hover:bg-white/5 dark:hover:text-neutral-100">
        @include('partials.icon', ['name' => 'bell', 'class' => 'size-4.5'])
        <span data-alerts-badge @if (! $unseen) hidden @endif
              class="absolute right-0.5 top-0.5 grid h-4 min-w-4 place-items-center rounded-full bg-red-600 px-1 text-[10px] font-semibold leading-none text-white ring-2 ring-white dark:ring-neutral-950">{{ $unseen > 9 ? '9+' : $unseen }}</span>
    </button>

    <div data-dropdown-menu class="absolute right-0 z-50 mt-1.5 hidden w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xl shadow-neutral-950/10 dark:border-white/10 dark:bg-neutral-900 dark:shadow-black/50">
        <div class="flex items-center justify-between gap-3 border-b border-neutral-100 px-4 py-3 dark:border-white/5">
            <p class="text-sm font-semibold text-neutral-900 dark:text-white">{{ __('app.alerts.title') }}</p>
            @if ($alerts->isNotEmpty())
                <span class="text-xs text-neutral-500 dark:text-neutral-400">{{ trans_choice('app.alerts.count', $alerts->count(), ['count' => $alerts->count()]) }}</span>
            @endif
        </div>
        <div class="max-h-96 overflow-y-auto">
            @forelse ($alerts as $alert)
                <a href="{{ $alert['url'] }}" class="flex gap-3 border-b border-neutral-100 px-4 py-3 transition last:border-0 hover:bg-neutral-50 dark:border-white/5 dark:hover:bg-white/5">
                    <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $tones[$alert['kind']] }}"></span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium text-neutral-800 dark:text-neutral-100">{{ $alert['title'] }}</span>
                        <span class="block truncate text-xs text-neutral-500 dark:text-neutral-400">{{ $alert['meta'] }}</span>
                    </span>
                </a>
            @empty
                <div class="flex flex-col items-center gap-2 px-4 py-8 text-center">
                    <span class="grid size-9 place-items-center rounded-full bg-green-500/10 text-green-600 dark:text-green-400">
                        @include('partials.icon', ['name' => 'check', 'class' => 'size-4.5', 'stroke' => 2])
                    </span>
                    <p class="text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.alerts.empty') }}</p>
                </div>
            @endforelse
        </div>
        <a href="{{ route('summary') }}" class="block border-t border-neutral-100 px-4 py-2.5 text-center text-sm font-medium text-brand-600 transition hover:bg-neutral-50 dark:border-white/5 dark:text-brand-400 dark:hover:bg-white/5">{{ __('app.alerts.view_summary') }}</a>
    </div>
</div>
