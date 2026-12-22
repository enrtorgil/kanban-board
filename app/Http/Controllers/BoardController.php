<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BoardController extends Controller
{
    public function show(Request $request, Project $project): View
    {
        $project->load([
            'statuses.tasks' => fn ($query) => $query->with(['labels', 'assignees'])->withCount(self::counts()),
            'labels',
            'members' => fn ($query) => $query->orderByRaw('project_user.role = ? desc', ['owner'])->orderBy('name'),
        ]);

        return view('projects.board', [
            'project' => $project,
            'contacts' => self::contacts($project),
            'canEdit' => $request->user()->can('edit', $project),
            'canManage' => $request->user()->can('manage', $project),
            'structure' => self::structure($request, $project),
        ]);
    }

    /**
     * What changed since the board was drawn: every column's order, fresh cards for tasks touched since then,
     * and a fingerprint of columns, labels and people that makes the page reload when it changes.
     */
    public function sync(Request $request, Project $project): JsonResponse
    {
        $since = Carbon::createFromTimestamp(max(0, $request->integer('since')));
        $now = now();
        $canEdit = $request->user()->can('edit', $project);

        $tasks = $project->tasks()->orderBy('position')->orderBy('id')->get(['id', 'number', 'status_id', 'updated_at']);
        $changed = $tasks->filter(fn (Task $task) => $task->updated_at->gte($since))->pluck('id');

        $cards = $changed->isEmpty() ? collect() : $project->tasks()
            ->whereIn('id', $changed)
            ->with(['labels', 'assignees'])
            ->withCount(self::counts())
            ->get()
            ->mapWithKeys(fn (Task $task) => [$task->number => self::card($project, $task, $canEdit)]);

        return response()->json([
            'now' => $now->getTimestamp(),
            'structure' => self::structure($request, $project),
            'columns' => $tasks->groupBy('status_id')->map(fn ($group) => $group->pluck('number')->values()),
            'cards' => $cards,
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

        $task->refresh();

        return response()->json(['ok' => true, 'done' => $task->completed_at !== null, 'version' => $task->version]);
    }

    /** People a task can be assigned to: the owner's contacts, project members among them. */
    /**
     * @return Collection<int, Contact>
     */
    public static function contacts(Project $project): Collection
    {
        return Contact::query()->where('user_id', $project->user_id)->orderBy('name')->get();
    }

    /**
     * @return array<int|string, mixed>
     */
    public static function counts(): array
    {
        return ['comments', 'subtasks', 'subtasks as subtasks_done_count' => fn ($query) => $query->where('is_done', true)];
    }

    public static function card(Project $project, Task $task, bool $canEdit = true): string
    {
        return view('projects.partials.card', ['project' => $project, 'task' => $task, 'canEdit' => $canEdit])->render();
    }

    private static function structure(Request $request, Project $project): string
    {
        return md5(json_encode([
            $project->statuses()->get(['id', 'name', 'color', 'description', 'wip_limit', 'is_done', 'position']),
            $project->labels()->get(['id', 'name', 'color']),
            Contact::query()->where('user_id', $project->user_id)->orderBy('id')->get(['id', 'name', 'color', 'photo']),
            $project->roleFor($request->user())?->value,
        ]));
    }
}
