<?php

namespace App\Support;

use App\Models\Status;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;

/** Deadlines and WIP limits worth a look, computed on the fly; the user stores which ones they silenced. */
class Alerts
{
    /**
     * @return Collection<int, array{key: string, kind: string, title: string, meta: string, url: string}>
     */
    public static function for(User $user): Collection
    {
        $dismissed = $user->dismissed_alerts ?? [];

        return self::all($user)->reject(fn (array $alert) => in_array($alert['key'], $dismissed, true))->values();
    }

    /**
     * @return Collection<int, array{key: string, kind: string, title: string, meta: string, url: string}>
     */
    private static function all(User $user): Collection
    {
        $projects = $user->projects()->active()->pluck('projects.id');

        if ($projects->isEmpty()) {
            return collect();
        }

        $tasks = Task::query()
            ->with('project')
            ->whereIn('project_id', $projects)
            ->whereNull('completed_at')
            ->whereNotNull('due_on')
            ->whereDate('due_on', '<=', today()->addDay())
            ->orderBy('due_on')
            ->limit(20)
            ->get()
            ->map(function (Task $task) {
                $kind = match (true) {
                    $task->due_on->isToday() => 'today',
                    $task->due_on->isFuture() => 'tomorrow',
                    default => 'overdue',
                };

                return [
                    'key' => "{$kind}:{$task->id}:{$task->due_on->toDateString()}",
                    'kind' => $kind,
                    'title' => $task->title,
                    'meta' => $task->reference().' - '.__('app.alerts.'.$kind, ['date' => $task->due_on->isoFormat('D MMM')]),
                    'url' => route('projects.tasks.show', [$task->project, $task]),
                ];
            });

        $columns = Status::query()
            ->with('project')
            ->whereIn('project_id', $projects)
            ->whereNotNull('wip_limit')
            ->withCount('tasks')
            ->get()
            ->filter(fn (Status $status) => $status->tasks_count > $status->wip_limit)
            ->map(fn (Status $status) => [
                'key' => "wip:{$status->id}:{$status->tasks_count}",
                'kind' => 'wip',
                'title' => $status->name,
                'meta' => $status->project->name.' - '.__('app.alerts.wip', ['count' => $status->tasks_count, 'limit' => $status->wip_limit]),
                'url' => route('projects.show', $status->project_id),
            ]);

        return $tasks->concat($columns)->values();
    }

    /** Silences one alert, or all of them; an alert comes back once its date or count changes. */
    public static function dismiss(User $user, ?string $key = null): void
    {
        $current = self::all($user)->pluck('key');
        $dismissed = $current->intersect($user->dismissed_alerts ?? [])
            ->concat($key === null ? $current : $current->intersect([$key]))
            ->unique()->values()->all();

        $user->forceFill(['dismissed_alerts' => $dismissed])->save();
    }
}
