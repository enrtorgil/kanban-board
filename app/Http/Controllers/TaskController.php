<?php

namespace App\Http\Controllers;

use App\Enums\Priority;
use App\Enums\TaskType;
use App\Models\Project;
use App\Models\Task;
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
            $task = new Task(collect($validated)->except('labels')->all());
            $task->type ??= TaskType::Task;
            $task->priority ??= Priority::Medium;
            $task->project()->associate($project);
            $task->number = $project->takeNumber();
            $task->created_by = $request->user()->id;
            $task->position = (int) $project->tasks()->where('status_id', $task->status_id)->max('position') + 1;
            $task->save();
            $task->labels()->sync($validated['labels'] ?? []);

            return $task;
        });

        if ($request->expectsJson()) {
            return response()->json(['card' => $this->card($project, $task), 'status_id' => $task->status_id], 201);
        }

        return redirect()->route('projects.show', $project)
            ->with('status', __('app.tasks.created', ['key' => $project->key.'-'.$task->number]));
    }

    public function show(Request $request, Project $project, Task $task): View
    {
        $task->setRelation('project', $project)->load([
            'status', 'assignee', 'labels', 'subtasks', 'creator',
            'comments.user', 'activities.user',
        ]);
        $project->load(['statuses', 'labels']);

        return view('tasks.show', [
            'project' => $project,
            'task' => $task,
            'contacts' => $request->user()->contacts()->orderBy('name')->get(),
        ]);
    }

    /** Partial update: only the fields sent are validated and saved. */
    public function update(Request $request, Project $project, Task $task): Response
    {
        $validated = $request->validate($this->rules($request, $project));

        DB::transaction(function () use ($request, $project, $task, $validated) {
            $task->fill(collect($validated)->except('labels')->all());

            if ($task->isDirty('status_id')) {
                $task->position = (int) $project->tasks()->where('status_id', $task->status_id)->max('position') + 1;
            }

            $task->save();

            if ($request->has('labels')) {
                $this->syncLabels($request, $task, $validated['labels'] ?? []);
            }
        });

        if ($request->expectsJson()) {
            return response()->json([
                'card' => $this->card($project, $task),
                'status_id' => $task->status_id,
                'message' => __('app.tasks.saved'),
            ]);
        }

        return back()->with('status', __('app.tasks.saved'));
    }

    public function destroy(Request $request, Project $project, Task $task): Response
    {
        $key = $project->key.'-'.$task->number;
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
            'type' => [$optional, Rule::enum(TaskType::class)],
            'priority' => [$optional, Rule::enum(Priority::class)],
            'assignee_id' => [$optional, 'nullable', 'integer', Rule::exists('contacts', 'id')->where('user_id', $request->user()->id)],
            'start_on' => [$optional, 'nullable', 'date'],
            'due_on' => [$optional, 'nullable', 'date'],
            'estimate' => [$optional, 'nullable', 'integer', 'min:0', 'max:999'],
            'labels' => [$optional, 'nullable', 'array', 'max:20'],
            'labels.*' => ['integer', Rule::exists('labels', 'id')->where('project_id', $project->id)],
        ];
    }

    /**
     * @param  list<int>  $ids
     */
    private function syncLabels(Request $request, Task $task, array $ids): void
    {
        $before = $task->labels()->pluck('name')->sort()->values();
        $task->labels()->sync($ids);
        $after = $task->labels()->pluck('name')->sort()->values();

        if ($before->all() !== $after->all()) {
            $task->activities()->create([
                'event' => 'labels',
                'user_id' => $request->user()->id,
                'old_value' => mb_substr($before->implode(', '), 0, 255) ?: null,
                'new_value' => mb_substr($after->implode(', '), 0, 255) ?: null,
            ]);
        }
    }

    private function card(Project $project, Task $task): string
    {
        $task->load(['labels', 'assignee'])
            ->loadCount(['comments', 'subtasks', 'subtasks as subtasks_done_count' => fn ($q) => $q->where('is_done', true)]);

        return view('projects.partials.card', ['project' => $project, 'task' => $task])->render();
    }
}
