<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function manage(User $user, Project $project): bool
    {
        return $project->user_id === $user->id;
    }
}
