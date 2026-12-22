<?php

namespace App\Http\Controllers;

use App\Enums\Priority;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class TaskController extends Controller
{
    public function store(Request $request, Project $project): Response
    {
        $validated = $request->validate($this->rules($request, $project, creating: true));

        $task = DB::transaction(function () use ($request, $project, $validated) {
            $task = new Task(collect($validated)->except(['labels', 'assignees', 'version'])->all());
            $task->priority ??= Priority::Medium;
            $task->project()->associate($project);
            $task->number = $project->takeNumber();
            $task->created_by = $request->user()->id;
            $task->position = (int) $project->tasks()->where('status_id', $task->status_id)->max('position') + 1;
            $task->save();
            $task->labels()->sync($validated['labels'] ?? []);
            $task->assignees()->sync($validated['assignees'] ?? []);

            return $task;
        });

        if ($request->expectsJson()) {
            return response()->json(['card' => $this->card($project, $task), 'status_id' => $task->status_id], 201);
        }

        return redirect()->route('projects.show', $project)
            ->with('status', __('app.tasks.created', ['key' => $task->key()]));
    }

    public function show(Request $request, Project $project, Task $task): View
    {
        $task->setRelation('project', $project)->load([
            'status', 'assignees', 'labels', 'subtasks', 'creator',
            'comments.user', 'activities.user',
        ]);
        $project->load(['statuses', 'labels']);

        return view('tasks.show', [
            'project' => $project,
            'task' => $task,
            'contacts' => BoardController::contacts($project),
            'canEdit' => $request->user()->can('edit', $project),
            'canManage' => $request->user()->can('manage', $project),
        ]);
    }

    /** Polled by an open task page to notice changes made by someone else. */
    public function version(Project $project, Task $task): JsonResponse
    {
        return response()->json(['version' => $task->version]);
    }

    /**
     * Partial update: only the fields sent are validated and saved. A `version` older than the stored one
     * means someone else changed the task since the page was loaded, and the save is refused.
     */
    public function update(Request $request, Project $project, Task $task): Response
    {
        $validated = $request->validate($this->rules($request, $project));

        if ($request->filled('version') && $request->integer('version') !== $task->version) {
            $message = __('app.tasks.conflict');

            return $request->expectsJson()
                ? response()->json(['message' => $message, 'conflict' => true, 'version' => $task->version], 409)
                : back()->withInput()->with('error', $message);
        }

        DB::transaction(function () use ($request, $project, $task, $validated) {
            $task->fill(collect($validated)->except(['labels', 'assignees', 'version'])->all());

            if ($task->isDirty('status_id')) {
                $task->position = (int) $project->tasks()->where('status_id', $task->status_id)->max('position') + 1;
            }

            $task->save();

            if ($request->has('labels')) {
                $this->syncNamed($request, $task, 'labels', $validated['labels'] ?? []);
            }

            if ($request->has('assignees')) {
                $this->syncNamed($request, $task, 'assignees', $validated['assignees'] ?? []);
            }
        });

        if ($request->expectsJson()) {
            return response()->json([
                'card' => $this->card($project, $task),
                'status_id' => $task->status_id,
                'version' => $task->version,
                'message' => __('app.tasks.saved'),
            ]);
        }

        return back()->with('status', __('app.tasks.saved'));
    }

    public function destroy(Request $request, Project $project, Task $task): Response
    {
        $key = $task->key();
        $task->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => __('app.tasks.deleted', ['key' => $key])]);
        }

        return redirect()->route('projects.show', $project)->with('status', __('app.tasks.deleted', ['key' => $key]));
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Request $request, Project $project, bool $creating = false): array
    {
        $optional = $creating ? 'nullable' : 'sometimes';

        return [
            'title' => [$creating ? 'required' : 'sometimes', 'string', 'max:200'],
            'status_id' => [$creating ? 'required' : 'sometimes', 'integer', Rule::exists('statuses', 'id')->where('project_id', $project->id)],
            'description' => [$optional, 'nullable', 'string', 'max:20000'],
            'priority' => [$optional, Rule::enum(Priority::class)],
            'assignees' => [$optional, 'nullable', 'array', 'max:20'],
            'assignees.*' => ['integer', Rule::exists('contacts', 'id')->where('user_id', $project->user_id)],
            'start_on' => [$optional, 'nullable', 'date'],
            'due_on' => [$optional, 'nullable', 'date'],
            'estimate' => [$optional, 'nullable', 'integer', 'min:0', 'max:999'],
            'labels' => [$optional, 'nullable', 'array', 'max:20'],
            'labels.*' => ['integer', Rule::exists('labels', 'id')->where('project_id', $project->id)],
            'version' => ['sometimes', 'nullable', 'integer'],
        ];
    }

    /**
     * Syncs labels or assignees and writes the names before and after to the history.
     *
     * @param  'labels'|'assignees'  $relation
     * @param  list<int>  $ids
     */
    private function syncNamed(Request $request, Task $task, string $relation, array $ids): void
    {
        $before = $task->{$relation}()->pluck('name')->sort()->values();
        $task->{$relation}()->sync($ids);
        $after = $task->{$relation}()->pluck('name')->sort()->values();

        if ($before->all() !== $after->all()) {
            $task->increment('version');
            $task->activities()->create([
                'event' => $relation,
                'user_id' => $request->user()->id,
                'old_value' => mb_substr($before->implode(', '), 0, 255) ?: null,
                'new_value' => mb_substr($after->implode(', '), 0, 255) ?: null,
            ]);
        }
    }

    private function card(Project $project, Task $task): string
    {
        $task->load(['labels', 'assignees'])->loadCount(BoardController::counts());

        return BoardController::card($project, $task);
    }
}
