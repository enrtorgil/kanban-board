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
        $task->touch();

        return redirect()->to(route('projects.tasks.show', [$project, $task]).'#comments')
            ->with('status', __('app.comments.created'));
    }

    /** Only the author edits a comment; the owner can also delete it. */
    public function update(Request $request, Project $project, Task $task, Comment $comment): RedirectResponse
    {
        abort_unless($comment->user_id === $request->user()->id, 403);

        $comment->update($this->validated($request));

        return redirect()->to(route('projects.tasks.show', [$project, $task]).'#comment-'.$comment->id)
            ->with('status', __('app.comments.saved'));
    }

    public function destroy(Request $request, Project $project, Task $task, Comment $comment): RedirectResponse
    {
        abort_unless($comment->user_id === $request->user()->id || $project->isOwnedBy($request->user()), 403);

        $comment->delete();
        $task->touch();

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
