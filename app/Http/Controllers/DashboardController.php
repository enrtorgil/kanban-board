<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $projects = $user->projects()->active()
            ->withCount([
                'tasks',
                'tasks as done_count' => fn ($query) => $query->whereNotNull('completed_at'),
            ])
            ->latest('updated_at')
            ->get();

        $tasks = fn () => Task::query()->whereIn('project_id', $projects->pluck('id'));

        return view('dashboard', [
            'projects' => $projects->take(6),
            'stats' => [
                'projects' => $projects->count(),
                'open' => $tasks()->whereNull('completed_at')->count(),
                'done_week' => $tasks()->where('completed_at', '>=', now()->subDays(7))->count(),
                'overdue' => $tasks()->whereNull('completed_at')->whereDate('due_on', '<', today())->count(),
            ],
            'dueSoon' => $tasks()
                ->with(['project', 'status', 'assignee'])
                ->whereNull('completed_at')
                ->whereNotNull('due_on')
                ->whereDate('due_on', '<=', today()->addDays(7))
                ->orderBy('due_on')
                ->limit(6)
                ->get(),
            'activity' => Activity::query()
                ->with(['task.project', 'user'])
                ->whereHas('task', fn ($query) => $query->whereIn('project_id', $projects->pluck('id')))
                ->latest()
                ->latest('id')
                ->limit(8)
                ->get(),
        ]);
    }
}
