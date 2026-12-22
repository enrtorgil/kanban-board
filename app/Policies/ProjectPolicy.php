<?php

namespace App\Policies;

use App\Enums\ProjectRole;
use App\Models\Project;
use App\Models\User;

/** Viewers read, editors also change tasks, the owner also runs the project: settings, columns, labels and members. */
class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        return $project->roleFor($user) !== null;
    }

    public function edit(User $user, Project $project): bool
    {
        return (bool) $project->roleFor($user)?->canEdit();
    }

    public function manage(User $user, Project $project): bool
    {
        return $project->roleFor($user) === ProjectRole::Owner;
    }
}
