<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, Project $project, Task $task): RedirectResponse
    {
        $task->comments()->create($this->validated($request) + ['user_id' => $request->user()->id]);

        return redirect()->to(route('projects.tasks.show', [$project, $task]).'#comments')
            ->with('status', __('app.comments.created'));
    }

    public function update(Request $request, Project $project, Task $task, Comment $comment): RedirectResponse
    {
        $comment->update($this->validated($request));

        return redirect()->to(route('projects.tasks.show', [$project, $task]).'#comment-'.$comment->id)
            ->with('status', __('app.comments.saved'));
    }

    public function destroy(Project $project, Task $task, Comment $comment): RedirectResponse
    {
        $comment->delete();

        return redirect()->to(route('projects.tasks.show', [$project, $task]).'#comments')
            ->with('status', __('app.comments.deleted'));
    }

    /**
     * @return array<string, string>
     */
    private function validated(Request $request): array
    {
        return $request->validate(['body' => ['required', 'string', 'max:10000']]);
    }
}
