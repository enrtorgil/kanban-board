<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;

class ContactPolicy
{
    public function manage(User $user, Contact $contact): bool
    {
        return $contact->user_id === $user->id;
    }
}
