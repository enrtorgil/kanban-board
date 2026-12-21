<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BoardController extends Controller
{
    public function show(Request $request, Project $project): View
    {
        $project->load([
            'statuses.tasks' => fn ($query) => $query->with(['labels', 'assignee'])
                ->withCount(['comments', 'subtasks', 'subtasks as subtasks_done_count' => fn ($q) => $q->where('is_done', true)]),
            'labels',
        ]);

        return view('projects.board', [
            'project' => $project,
            'contacts' => $request->user()->contacts()->orderBy('name')->get(),
        ]);
    }

    /** The client sends the column's full order after a drop; ids from other projects are ignored. */
    public function move(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'task' => ['required', 'integer'],
            'status_id' => ['required', 'integer', Rule::exists('statuses', 'id')->where('project_id', $project->id)],
            'order' => ['required', 'array', 'max:2000'],
            'order.*' => ['integer'],
        ]);

        $task = $project->tasks()->where('number', $validated['task'])->firstOrFail();

        DB::transaction(function () use ($project, $task, $validated) {
            if ($task->status_id !== (int) $validated['status_id']) {
                $task->status_id = (int) $validated['status_id'];
                $task->save();
            }

            $ids = $project->tasks()
                ->where('status_id', $validated['status_id'])
                ->whereIn('number', $validated['order'])
                ->pluck('id', 'number');

            foreach (array_values(array_unique($validated['order'])) as $position => $number) {
                if (isset($ids[$number])) {
                    Task::query()->whereKey($ids[$number])->update(['position' => $position]);
                }
            }
        });

        return response()->json(['ok' => true, 'done' => $task->fresh()->completed_at !== null]);
    }
}
