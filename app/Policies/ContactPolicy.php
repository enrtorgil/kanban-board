<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ContactPolicy
{
    public function manage(User $user, Contact $contact): bool
    {
        return $contact->user_id === $user->id;
    }

    /** Members of a shared project see the owner's contacts on its cards. */
    public function view(User $user, Contact $contact): bool
    {
        return $this->manage($user, $contact) || DB::table('project_user')
            ->join('projects', 'projects.id', '=', 'project_user.project_id')
            ->where('project_user.user_id', $user->id)
            ->where('projects.user_id', $contact->user_id)
            ->exists();
    }
}
