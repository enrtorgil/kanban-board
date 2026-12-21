<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Status;
use App\Support\Colors;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StatusController extends Controller
{
    public const MAX = 30;

    public function store(Request $request, Project $project): RedirectResponse
    {
        if ($project->statuses()->count() >= self::MAX) {
            throw ValidationException::withMessages(['name' => __('app.statuses.too_many', ['max' => self::MAX])]);
        }

        $status = $project->statuses()->make($this->validated($request));
        $status->position = (int) $project->statuses()->max('position') + 1;
        $status->save();

        return back()->with('status', __('app.statuses.created'));
    }

    public function update(Request $request, Project $project, Status $status): RedirectResponse
    {
        $status->fill($this->validated($request));
        $doneChanged = $status->isDirty('is_done');
        $status->save();

        if ($doneChanged) {
            $status->tasks()->update(['completed_at' => $status->is_done ? now() : null]);
        }

        return back()->with('status', __('app.statuses.saved'));
    }

    public function reorder(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'order' => ['required', 'array', 'max:'.self::MAX],
            'order.*' => ['integer', Rule::exists('statuses', 'id')->where('project_id', $project->id)],
        ]);

        DB::transaction(function () use ($project, $validated) {
            foreach (array_values(array_unique($validated['order'])) as $position => $id) {
                $project->statuses()->whereKey($id)->update(['position' => $position]);
            }
        });

        return response()->json(['ok' => true]);
    }

    /** The column's tasks move to another column of the same project before it goes. */
    public function destroy(Request $request, Project $project, Status $status): RedirectResponse
    {
        if ($project->statuses()->count() <= 1) {
            return back()->withErrors(['status' => __('app.statuses.last')]);
        }

        $validated = $request->validate([
            'move_to' => ['required', 'integer', Rule::exists('statuses', 'id')->where('project_id', $project->id), Rule::notIn([$status->id])],
        ]);

        DB::transaction(function () use ($project, $status, $validated) {
            $target = $project->statuses()->findOrFail($validated['move_to']);
            $offset = (int) $target->tasks()->max('position') + 1;

            foreach ($status->tasks as $task) {
                $task->status_id = $target->id;
                $task->position = $offset++;
                $task->save();
            }

            $status->delete();
        });

        return back()->with('status', __('app.statuses.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'color' => ['required', Colors::RULE],
            'description' => ['nullable', 'string', 'max:255'],
            'wip_limit' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        return $validated + ['is_done' => $request->boolean('is_done')];
    }
}
