<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SummaryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $projects = $user->projects()->active()
            ->withCount([
                'tasks',
                'tasks as done_count' => fn ($query) => $query->whereNotNull('completed_at'),
                'tasks as overdue_count' => fn ($query) => $query->whereNull('completed_at')->whereDate('due_on', '<', today()),
            ])
            ->orderByDesc('project_user.is_favorite')
            ->latest('projects.updated_at')
            ->get();

        $tasks = fn () => Task::query()->whereIn('project_id', $projects->pluck('id'));

        return view('summary', [
            'projects' => $projects->take(8),
            'stats' => [
                'projects' => $projects->count(),
                'open' => $projects->sum('tasks_count') - $projects->sum('done_count'),
                'overdue' => $projects->sum('overdue_count'),
                'done_week' => $tasks()->where('completed_at', '>=', now()->subDays(7))->count(),
            ],
            'dueSoon' => $tasks()
                ->with(['project', 'status', 'assignees'])
                ->whereNull('completed_at')
                ->whereNotNull('due_on')
                ->whereDate('due_on', '<=', today()->addDays(7))
                ->orderBy('due_on')
                ->limit(8)
                ->get(),
            'activity' => Activity::query()
                ->with(['task.project', 'user'])
                ->whereHas('task', fn ($query) => $query->whereIn('project_id', $projects->pluck('id')))
                ->latest()
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }
}
