<?php

namespace App\Support;

use App\Enums\ProjectRole;
use App\Models\Contact;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\User;
use App\Notifications\ProjectShared;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Sharing a project. Everyone, with an account or not, gets a link that works once: nobody is added without
 * accepting, and the answer never tells whether an address has an account.
 */
class Members
{
    public const SESSION_KEY = 'invitation';

    public const MAX = 50;

    /** An invitation link stops working this long after it was last sent. */
    public const TTL_DAYS = 14;

    /** Whether the email went out. The public demo never sends mail: the owner copies the link instead. */
    public static function invite(Project $project, User $inviter, string $email, ProjectRole $role): bool
    {
        $invitation = $project->invitations()->firstOrNew(['email' => $email]);
        $invitation->role = $role;
        $invitation->invited_by = $inviter->id;
        $invitation->updated_at = now();
        $invitation->save();

        if (Demo::enabled()) {
            return false;
        }

        try {
            Notification::route('mail', $email)->notify(new ProjectShared($project, $inviter, $invitation));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    public static function join(Project $project, User $user, ProjectRole $role): void
    {
        DB::transaction(function () use ($project, $user, $role) {
            if ($project->roleFor($user) === null) {
                $project->members()->attach($user->id, ['role' => $role->value]);
            }

            self::contactFor($project, $user);
            self::contactFor($project, $project->user);
        });
    }

    public static function accept(Invitation $invitation, User $user): Project
    {
        $project = $invitation->project;
        self::join($project, $user, $invitation->role);
        $invitation->delete();

        return $project;
    }

    /** Accepts the invitation link opened before signing in, if any. */
    public static function acceptFromSession(Request $request): ?Project
    {
        $token = $request->session()->pull(self::SESSION_KEY);
        $invitation = $token ? Invitation::query()->valid()->with('project.user')->where('token', $token)->first() : null;

        if (! $invitation || $request->user()->is_guest) {
            return null;
        }

        return self::accept($invitation, $request->user());
    }

    /**
     * Hands the project to another member; the previous owner stays as editor. Assignees move to the new
     * owner's contacts, since a project's tasks are assigned from its owner's contacts.
     */
    public static function transfer(Project $project, User $to): void
    {
        DB::transaction(function () use ($project, $to) {
            $from = $project->user;
            $project->members()->updateExistingPivot($from->id, ['role' => ProjectRole::Editor->value]);
            $project->members()->updateExistingPivot($to->id, ['role' => ProjectRole::Owner->value]);
            $project->user()->associate($to)->save();

            $used = DB::table('contact_task')->whereIn('task_id', $project->tasks()->select('id'))->distinct()->pluck('contact_id');

            foreach (Contact::query()->whereIn('id', $used)->where('user_id', $from->id)->get() as $old) {
                DB::table('contact_task')->where('contact_id', $old->id)->whereIn('task_id', $project->tasks()->select('id'))
                    ->update(['contact_id' => self::copyContact($old, $to)->id]);
            }

            foreach ($project->members()->get() as $member) {
                self::contactFor($project, $member);
            }
        });
    }

    /** Members appear in the owner's contacts, which are the people a project's tasks can be assigned to. */
    public static function contactFor(Project $project, User $member): Contact
    {
        $contacts = Contact::query()->where('user_id', $project->user_id);

        $contact = (clone $contacts)->where('member_id', $member->id)->first()
            ?? (clone $contacts)->whereNull('member_id')->where('email', $member->email)->first()
            ?? new Contact(['name' => $member->name, 'email' => $member->email, 'color' => Colors::random()]);

        $contact->user_id = $project->user_id;
        $contact->member_id = $member->id;
        $contact->save();

        return $contact;
    }

    /** The same person in another user's contacts: matched by member, email or name, or copied with the photo. */
    private static function copyContact(Contact $old, User $owner): Contact
    {
        $contacts = Contact::query()->where('user_id', $owner->id);

        $match = ($old->member_id ? (clone $contacts)->where('member_id', $old->member_id)->first() : null)
            ?? ($old->email ? (clone $contacts)->whereNull('member_id')->where('email', $old->email)->first() : null)
            ?? (clone $contacts)->whereNull('member_id')->where('name', $old->name)->first();

        if ($match) {
            return $match;
        }

        $copy = $old->replicate(['photo']);
        $copy->user_id = $owner->id;
        $copy->photo = null;
        $copy->save();

        if ($old->photo && Storage::disk('local')->exists($old->photo)) {
            Photo::store($copy, Storage::disk('local')->get($old->photo));
        }

        return $copy;
    }
}
