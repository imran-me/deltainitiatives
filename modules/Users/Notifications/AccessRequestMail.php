<?php

namespace Modules\Users\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Users\Models\User;

/** E-mails around self-registration: new request (to approvers) and the decision (to the person). */
class AccessRequestMail extends Notification
{
    public function __construct(public string $kind, public User $subject, public ?string $note = null) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $role = config("users.roles.{$this->subject->role}.label") ?? config("users.roles.{$this->subject->requested_role}.label") ?? 'team member';

        return match ($this->kind) {
            'requested' => (new MailMessage)
                ->subject("New access request: {$this->subject->name}")
                ->greeting("Hello {$notifiable->name},")
                ->line("{$this->subject->name} ({$this->subject->email}) asked for access to the Delta Initiatives admin as {$role}.")
                ->when($this->subject->request_note, fn ($m) => $m->line('Their note: '.$this->subject->request_note))
                ->action('Review the request', route('admin.users.requests'))
                ->line('Nothing happens until someone approves it.'),
            'approved' => (new MailMessage)
                ->subject('Your Delta Initiatives access is approved')
                ->greeting("Hello {$notifiable->name},")
                ->line("Your account has been approved. Your role: {$role}.")
                ->line('Sign in with the e-mail address and the password you chose when you registered.')
                ->action('Sign in', route('admin.login'))
                ->line('Forgot the password? Use "Forgot your password?" on the sign-in page.'),
            default => (new MailMessage)
                ->subject('Your Delta Initiatives access request')
                ->greeting("Hello {$notifiable->name},")
                ->line('Thank you for your interest. Your request for admin access was not approved.')
                ->when($this->note, fn ($m) => $m->line('Note from the team: '.$this->note))
                ->line('If you think this is a mistake, reply to this e-mail.'),
        };
    }
}
