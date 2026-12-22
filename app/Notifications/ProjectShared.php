<?php

namespace App\Notifications;

use App\Models\Invitation;
use App\Models\Project;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Invitation email: the link joins the project from any account, or after signing up. */
class ProjectShared extends Notification
{
    public function __construct(
        public Project $project,
        public User $inviter,
        public Invitation $invitation,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $replace = ['name' => $this->inviter->name, 'project' => $this->project->name];

        return (new MailMessage)
            ->subject(__('app.members.mail.subject', $replace))
            ->line(__('app.members.mail.body', $replace))
            ->action(__('app.members.mail.accept'), $this->invitation->url())
            ->line(__('app.members.mail.hint'));
    }
}
