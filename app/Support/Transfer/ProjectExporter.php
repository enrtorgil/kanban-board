<?php

namespace App\Support\Transfer;

use App\Models\Project;
use App\Models\Task;
use App\Support\Photo;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** JSON shared by export, import and the sample project: records link through file-local `ref` numbers. */
class ProjectExporter
{
    public const FORMAT = 'kanbanboard';

    public const VERSION = 1;

    /**
     * @param  Collection<int, Project>  $projects
     * @return array<string, mixed>
     */
    public static function export(Collection $projects): array
    {
        $projects = EloquentCollection::make($projects->all())->load([
            'statuses',
            'labels',
            'tasks' => fn ($query) => $query->orderBy('position')->orderBy('id'),
            'tasks.labels',
            'tasks.subtasks',
            'tasks.comments.user',
            'tasks.assignees',
        ]);

        return [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'exported_at' => now()->toIso8601String(),
            'projects' => $projects->map(fn (Project $project) => self::project($project))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function project(Project $project): array
    {
        $statusRefs = $project->statuses->pluck('id')->flip()->map(fn ($index) => $index + 1);
        $labelRefs = $project->labels->pluck('id')->flip()->map(fn ($index) => $index + 1);
        $contacts = $project->tasks->flatMap->assignees->unique('id')->sortBy('name')->values();
        $contactRefs = $contacts->pluck('id')->flip()->map(fn ($index) => $index + 1);

        return [
            'uid' => $project->uuid,
            'name' => $project->name,
            'description' => $project->description,
            'color' => $project->color,
            'starts_on' => $project->starts_on?->toDateString(),
            'ends_on' => $project->ends_on?->toDateString(),
            'archived' => $project->isArchived(),
            'statuses' => $project->statuses->map(fn ($status) => [
                'ref' => $statusRefs[$status->id],
                'name' => $status->name,
                'color' => $status->color,
                'description' => $status->description,
                'is_done' => $status->is_done,
                'wip_limit' => $status->wip_limit,
            ])->all(),
            'labels' => $project->labels->map(fn ($label) => [
                'ref' => $labelRefs[$label->id],
                'name' => $label->name,
                'color' => $label->color,
            ])->all(),
            'contacts' => $contacts->map(fn ($contact) => [
                'ref' => $contactRefs[$contact->id],
                'name' => $contact->name,
                'email' => $contact->email,
                'phone' => $contact->phone,
                'role' => $contact->role,
                'color' => $contact->color,
                'notes' => $contact->notes,
                'photo' => Photo::toDataUri($contact),
            ])->all(),
            'tasks' => $project->tasks->map(fn (Task $task) => [
                'number' => $task->number,
                'title' => $task->title,
                'description' => $task->description,
                'priority' => $task->priority->value,
                'status' => $statusRefs[$task->status_id] ?? null,
                'assignees' => $task->assignees->map(fn ($contact) => $contactRefs[$contact->id])->values()->all(),
                'labels' => $task->labels->map(fn ($label) => $labelRefs[$label->id])->values()->all(),
                'position' => $task->position,
                'start_on' => $task->start_on?->toDateString(),
                'due_on' => $task->due_on?->toDateString(),
                'estimate' => $task->estimate,
                'completed_at' => $task->completed_at?->toIso8601String(),
                'created_at' => $task->created_at?->toIso8601String(),
                'subtasks' => $task->subtasks->map(fn ($subtask) => [
                    'title' => $subtask->title,
                    'is_done' => $subtask->is_done,
                ])->all(),
                'comments' => $task->comments->sortBy('id')->map(fn ($comment) => [
                    'body' => $comment->body,
                    'author' => $comment->user?->name,
                    'created_at' => $comment->created_at?->toIso8601String(),
                ])->values()->all(),
            ])->all(),
        ];
    }

    public static function filename(?Project $project = null): string
    {
        $name = $project ? 'kanban-'.(Str::slug($project->name) ?: 'project') : 'kanban-projects';

        return $name.'-'.now()->format('Y-m-d').'.json';
    }
}
