<?php

namespace App\Http\Controllers;

use App\Enums\ProjectRole;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\User;
use App\Support\Members;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    public function store(Request $request, Project $project): RedirectResponse
    {
        abort_if($request->user()->is_guest, 403, __('app.members.guest_cannot_share'));

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'role' => ['required', Rule::enum(ProjectRole::class)->only(ProjectRole::assignable())],
        ]);
        $email = mb_strtolower($validated['email']);

        if ($project->members()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => __('app.members.already')]);
        }

        if ($project->members()->count() + $project->invitations()->count() >= Members::MAX) {
            throw ValidationException::withMessages(['email' => __('app.members.too_many', ['max' => Members::MAX])]);
        }

        $sent = Members::invite($project, $request->user(), $email, ProjectRole::from($validated['role']));

        return redirect()->to(route('projects.edit', $project).'#members')
            ->with($sent ? 'status' : 'warning', __($sent ? 'app.members.invited' : 'app.members.copy_instead', ['email' => $email]));
    }

    public function update(Request $request, Project $project, User $member): RedirectResponse
    {
        abort_if($project->isOwnedBy($member), 403);

        $validated = $request->validate([
            'role' => ['required', Rule::enum(ProjectRole::class)->only(ProjectRole::assignable())],
        ]);
        $project->members()->updateExistingPivot($member->id, ['role' => $validated['role']]);

        return redirect()->to(route('projects.edit', $project).'#members')
            ->with('status', __('app.members.role_saved', ['name' => $member->name]));
    }

    public function destroy(Project $project, User $member): RedirectResponse
    {
        abort_if($project->isOwnedBy($member), 403);

        $project->members()->detach($member->id);

        return redirect()->to(route('projects.edit', $project).'#members')
            ->with('status', __('app.members.removed', ['name' => $member->name]));
    }

    public function transfer(Project $project, User $member): RedirectResponse
    {
        abort_if($project->isOwnedBy($member) || $member->is_guest, 403);

        Members::transfer($project, $member);

        return redirect()->route('projects.show', $project)
            ->with('status', __('app.members.transferred', ['name' => $member->name, 'project' => $project->name]));
    }

    public function leave(Request $request, Project $project): RedirectResponse
    {
        abort_if($project->isOwnedBy($request->user()), 403);

        $project->members()->detach($request->user()->id);

        return redirect()->route('projects.index')->with('status', __('app.members.left', ['project' => $project->name]));
    }

    public function cancel(Project $project, Invitation $invitation): RedirectResponse
    {
        $invitation->delete();

        return redirect()->to(route('projects.edit', $project).'#members')
            ->with('status', __('app.members.cancelled', ['email' => $invitation->email]));
    }
}
