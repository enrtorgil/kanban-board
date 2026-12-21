<?php

namespace App\Support;

use App\Models\Status;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;

/** Deadlines and WIP limits worth a look, computed on the fly; the user stores which ones they saw. */
class Alerts
{
    /**
     * @return Collection<int, array{key: string, kind: string, title: string, meta: string, url: string}>
     */
    public static function for(User $user): Collection
    {
        $projects = $user->projects()->active()->pluck('id');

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
                    'meta' => $task->key().' - '.__('app.alerts.'.$kind, ['date' => $task->due_on->isoFormat('D MMM')]),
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

    /**
     * @param  Collection<int, array{key: string}>  $alerts
     */
    public static function unseen(User $user, Collection $alerts): int
    {
        $seen = $user->seen_alerts ?? [];

        return $alerts->reject(fn (array $alert) => in_array($alert['key'], $seen, true))->count();
    }

    public static function markSeen(User $user): void
    {
        $user->forceFill(['seen_alerts' => self::for($user)->pluck('key')->all()])->save();
    }
}
