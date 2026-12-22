<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Subtask;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SubtaskController extends Controller
{
    public const MAX = 100;

    public function store(Request $request, Project $project, Task $task): JsonResponse
    {
        $validated = $request->validate(['title' => ['required', 'string', 'max:200']]);

        if ($task->subtasks()->count() >= self::MAX) {
            throw ValidationException::withMessages(['title' => __('app.subtasks.too_many', ['max' => self::MAX])]);
        }

        $subtask = $task->subtasks()->create($validated + [
            'position' => (int) $task->subtasks()->max('position') + 1,
        ]);
        $task->touch();

        return response()->json([
            'html' => view('tasks.partials.subtask', compact('project', 'task', 'subtask'))->render(),
        ], 201);
    }

    public function update(Request $request, Project $project, Task $task, Subtask $subtask): JsonResponse
    {
        $subtask->update($request->validate([
            'title' => ['sometimes', 'string', 'max:200'],
            'is_done' => ['sometimes', 'boolean'],
        ]));
        $task->touch();

        return response()->json(['ok' => true]);
    }

    public function destroy(Project $project, Task $task, Subtask $subtask): JsonResponse
    {
        $subtask->delete();
        $task->touch();

        return response()->json(['ok' => true]);
    }
}
