@php
    $progress = $project->tasks_count ? (int) round($project->done_count / $project->tasks_count * 100) : 0;
    $isFavorite = (bool) $project->pivot->is_favorite;
    $mine = $project->user_id === auth()->id();
    $favoriteLabel = $isFavorite ? __('app.projects.unfavorite') : __('app.projects.favorite');
@endphp
<div class="group relative flex flex-col rounded-xl bg-white p-5 shadow-sm ring-1 ring-neutral-200 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-brand-300 dark:bg-neutral-900 dark:ring-white/10 dark:hover:ring-brand-500/40">
    <div class="flex items-start gap-3">
        <span class="grid size-10 shrink-0 place-items-center rounded-lg text-sm font-bold" style="background-color: {{ $project->color }}; color: {{ \App\Support\Colors::contrast($project->color) }}">
            {{ $project->initials() }}
        </span>
        <div class="min-w-0 flex-1">
            <h3 class="truncate font-semibold text-neutral-900 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-300">
                <a href="{{ route('projects.show', $project) }}" class="after:absolute after:inset-0 after:rounded-xl focus:outline-none focus-visible:after:ring-2 focus-visible:after:ring-brand-500">{{ $project->name }}</a>
            </h3>
            @if (! $mine || $project->members_count > 1)
                <p class="mt-0.5 flex items-center gap-1 truncate text-xs text-neutral-500 dark:text-neutral-400">
                    @include('partials.icon', ['name' => 'users', 'class' => 'size-3.5 shrink-0'])
                    {{ $mine ? trans_choice('app.members.count', $project->members_count, ['count' => $project->members_count]) : __('app.members.owner_is', ['name' => $project->user->name]) }}
                    @unless (\App\Enums\ProjectRole::from($project->pivot->role)->canEdit())
                        - {{ __('app.members.read_only') }}
                    @endunless
                </p>
            @endif
        </div>
        <form method="POST" action="{{ route('projects.favorite', $project) }}" class="relative z-10 -mr-1.5 -mt-1 shrink-0">
            @csrf
            @method('PATCH')
            <button type="submit" title="{{ $favoriteLabel }}" aria-label="{{ $favoriteLabel }}" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}"
                    class="rounded-md p-1.5 transition hover:bg-neutral-100 dark:hover:bg-white/5 {{ $isFavorite ? 'text-amber-500 dark:text-amber-400' : 'text-neutral-400 hover:text-amber-500 focus-visible:opacity-100 pointer-fine:opacity-0 pointer-fine:group-hover:opacity-100 dark:text-neutral-500' }}">
                @include('partials.star', ['filled' => $isFavorite])
            </button>
        </form>
    </div>

    @if ($project->description)
        <p class="mt-3 line-clamp-2 text-sm text-neutral-600 dark:text-neutral-400">{{ Str::limit(strip_tags($project->description), 160) }}</p>
    @endif

    <div class="mt-auto pt-4">
        <div class="mb-1.5 flex items-center justify-between text-xs text-neutral-500 dark:text-neutral-400">
            <span>{{ trans_choice('app.projects.tasks_count', $project->tasks_count, ['count' => $project->tasks_count]) }}</span>
            <span class="tabular-nums">{{ $progress }}%</span>
        </div>
        <div class="h-1.5 overflow-hidden rounded-full bg-neutral-100 dark:bg-white/10">
            <div class="progress-bar h-full rounded-full bg-brand-500" style="width: {{ $progress }}%"></div>
        </div>
        @if ($project->ends_on)
            <p class="mt-3 flex items-center gap-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                @include('partials.icon', ['name' => 'calendar', 'class' => 'size-3.5'])
                {{ __('app.projects.ends', ['date' => $project->ends_on->isoFormat('ll')]) }}
            </p>
        @endif
    </div>
</div>
